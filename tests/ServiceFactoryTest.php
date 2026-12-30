<?php

use Grafite\MissionControl\IssueService;
use Grafite\MissionControl\NotifyService;
use Grafite\MissionControlLaravel\Issue;
use Grafite\MissionControlLaravel\Notify;
use Grafite\MissionControlLaravel\ServiceFactory;
use Grafite\MissionControlLaravel\GrafiteMissionControlLaravelProvider;
use Grafite\MissionControl\AbstractReportingService;
use Illuminate\Support\Defer\DeferredCallbackCollection;
use Illuminate\Support\Facades\Config;
use PHPUnit\Framework\Attributes\DataProvider;

class ServiceFactoryTest extends TestCase
{
    public function tearDown(): void
    {
        unset($_SERVER['HTTP_X_REQUEST_ID']);

        parent::tearDown();
    }

    protected function timeouts(): array
    {
        $service = ServiceFactory::make(NotifyService::class);

        return (fn () => [$this->timeout, $this->connectTimeout])->call($service);
    }

    protected function bootProvider(bool $console): void
    {
        (function () use ($console) {
            $this->isRunningInConsole = $console;
        })->call($this->app);

        (new GrafiteMissionControlLaravelProvider($this->app))->boot();
    }

    public function testTimeoutsAreConfigurable()
    {
        $this->assertEquals([5, 2], $this->timeouts());

        Config::set('mission-control.delivery', ['timeout' => '1.5', 'connect_timeout' => 1]);

        $this->assertEquals([1.5, 1], $this->timeouts());
    }

    public static function invalidTimeouts(): array
    {
        return [[0], [-1], [''], [null], ['fast']];
    }

    #[DataProvider('invalidTimeouts')]
    public function testInvalidTimeoutsUseTheDefaults($value)
    {
        Config::set('mission-control.delivery', ['timeout' => $value, 'connect_timeout' => $value]);

        $this->assertEquals([5, 2], $this->timeouts());
    }

    public function testIssueOptionsAreConfigurable()
    {
        Http::fake();
        $_SERVER['HTTP_X_REQUEST_ID'] = 'abc';

        $report = function () {
            $issue = app(Issue::class);
            $issue->issueService->setBaseRequest(['report_query' => 'email=a@b.c&token=d']);
            $issue->exception(new Exception('Testing'));

            $request = Http::recorded()->last()[0];

            return [$request['report_query'], json_decode($request['data'], true)];
        };

        [$query, $data] = $report();

        $this->assertSame('email=a@b.c&token=[redacted]', $query);
        $this->assertArrayNotHasKey('X-Request-Id', $data['headers']);
        $this->assertNotNull($data['file_contents']);

        Config::set('mission-control.issues', [
            'headers' => ['X-Request-Id'],
            'redact' => ['email'],
            'source' => false,
        ]);

        [$query, $data] = $report();

        $this->assertSame('email=[redacted]&token=[redacted]', $query);
        $this->assertSame('abc', $data['headers']['X-Request-Id']);
        $this->assertNull($data['file_contents']);
    }

    public function testReportsOfWebRequestsCanBeDeferred()
    {
        Http::fake();
        Config::set('mission-control.delivery.defer', true);
        $this->bootProvider(console: false);

        $this->assertTrue(app(Notify::class)->send('a', 'b', 'c'));
        Http::assertNothingSent();

        app(DeferredCallbackCollection::class)->invoke();
        Http::assertSentCount(1);
    }

    public function testReportsAreNotDeferredByDefault()
    {
        Http::fake();
        $this->bootProvider(console: false);

        app(Notify::class)->send('a', 'b', 'c');

        Http::assertSentCount(1);
    }

    public function testReportsAreNotDeferredInTheConsole()
    {
        Http::fake();
        Config::set('mission-control.delivery.defer', true);
        $this->bootProvider(console: true);

        app(Notify::class)->send('a', 'b', 'c');

        Http::assertSentCount(1);
    }

    public function testTheApplicationsOwnDeferralIsKept()
    {
        Http::fake();
        $deferred = 0;

        AbstractReportingService::deferUsing(function () use (&$deferred) {
            $deferred++;
        });

        $this->bootProvider(console: false);
        app(Notify::class)->send('a', 'b', 'c');

        $this->assertSame(1, $deferred);
        Http::assertNothingSent();
    }
}
