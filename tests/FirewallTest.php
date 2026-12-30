<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Event;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Grafite\MissionControlLaravel\Events\AttackDetected;
use PHPUnit\Framework\Attributes\DataProvider;
use Grafite\MissionControlLaravel\Security;
use Grafite\MissionControlLaravel\Middleware\Firewall;

class FirewallTest extends TestCase
{
    public $security;

    public function setUp(): void
    {
        parent::setUp();

        Config::set('mission-control.environments', ['testing']);

        $this->security = Mockery::mock(Security::class);
        $this->security->shouldReceive('isMalicious')->andReturn(false);

        app()->instance(Security::class, $this->security);
    }

    protected function runFirewall($uri, $ipAddress, $userAgent = 'Mozilla/5.0')
    {
        $request = Request::create($uri, 'GET', [], [], [], [
            'REMOTE_ADDR' => $ipAddress,
            'HTTP_USER_AGENT' => $userAgent,
        ]);

        $passed = false;

        (new Firewall)->handle($request, function () use (&$passed) {
            $passed = true;

            return 'ok';
        });

        $this->assertTrue($passed);
    }

    public function testExcludedPathSkipsFirewall()
    {
        $this->security->shouldNotReceive('lookup');

        $this->runFirewall('/up', '8.8.8.8');
    }

    public function testHealthCheckFromPrivateIpSkipsFirewall()
    {
        $this->security->shouldNotReceive('lookup');

        $this->runFirewall('/', '10.0.1.23', 'ELB-HealthChecker/2.0');
    }

    public function testHealthCheckUserAgentFromPublicIpIsChecked()
    {
        $this->security->shouldReceive('lookup')->once()->andReturn([true, true]);

        $this->runFirewall('/', '8.8.8.8', 'ELB-HealthChecker/2.0');
    }

    public function testRegularRequestIsChecked()
    {
        $this->security->shouldReceive('lookup')->once()->andReturn([true, true]);

        $this->runFirewall('/', '8.8.8.8');
    }

    protected static function rejection(int $status): RequestException
    {
        return new RequestException(new Response(new \GuzzleHttp\Psr7\Response($status)));
    }

    public static function outages(): array
    {
        return [
            'unreachable' => [new ConnectionException('Connection refused')],
            'server error' => [self::rejection(503)],
            'rate limited' => [self::rejection(429)],
        ];
    }

    #[DataProvider('outages')]
    public function testOutagePausesLookupsForEveryone(Throwable $exception)
    {
        Event::fake([AttackDetected::class]);
        $this->security->shouldNotReceive('recordThreat');
        $this->security->shouldReceive('lookup')->once()->andThrow($exception);

        $this->runFirewall('/', '8.8.8.8');
        $this->runFirewall('/', '9.9.9.9');

        $this->assertNull(session('mission-control.validated-actor'));
        $this->assertNull(session('mission-control.bad-actor'));
        Event::assertNotDispatched(AttackDetected::class);
    }

    public function testLookupsResumeAfterThePause()
    {
        $this->security->shouldReceive('lookup')->twice()->andReturnUsing(
            fn () => throw new ConnectionException('Connection refused'),
            fn () => [true, true]
        );

        $this->runFirewall('/', '8.8.8.8');
        $this->travel(61)->seconds();
        $this->runFirewall('/', '8.8.8.8');

        $this->assertTrue(session('mission-control.validated-actor'));
    }

    public function testRejectedAddressOnlyPausesItself()
    {
        $this->security->shouldReceive('lookup')->with('8.8.8.8')->once()->andThrow(self::rejection(400));
        $this->security->shouldReceive('lookup')->with('9.9.9.9')->once()->andReturn([true, true]);

        $this->runFirewall('/', '8.8.8.8');
        $this->runFirewall('/', '8.8.8.8');
        $this->runFirewall('/', '9.9.9.9');
    }

    public function testCachedResultsAreUsedDuringAPause()
    {
        cache()->put('firewall-lookups-paused', true, 60);
        cache()->put('firewall-ip-scan-8.8.8.8', [true, true], 60);
        $this->security->shouldNotReceive('lookup');

        $this->runFirewall('/', '8.8.8.8');

        $this->assertTrue(session('mission-control.validated-actor'));
    }

    public function testBlockedAddressIsStillRecorded()
    {
        Event::fake([AttackDetected::class]);
        $this->security->shouldReceive('lookup')->once()->andReturn([false, true]);
        $this->security->shouldReceive('recordThreat')->once()->with('invalid-ip', [])
            ->andReturn(['type' => 'invalid-ip', 'data' => []]);

        $this->runFirewall('/', '8.8.8.8');

        $this->assertTrue(session('mission-control.bad-actor'));
        Event::assertDispatched(AttackDetected::class);
    }

    public function testAttacksAreDetectedDuringAnOutage()
    {
        Event::fake([AttackDetected::class]);
        $this->fakeOutage();
        app()->instance(Security::class, new Security);

        $this->runFirewall('/?file=php://input', '8.8.8.8');

        Event::assertDispatched(AttackDetected::class, function ($event) {
            return $event->threat['type'] === 'php' && $event->threat['ip'] === '8.8.8.8';
        });
    }
}
