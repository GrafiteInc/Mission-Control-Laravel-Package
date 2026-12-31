<?php

use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Mail\Events\MessageSent;
use Illuminate\Queue\Events\JobProcessed;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Grafite\MissionControlLaravel\Jobs\SendEmailRecord;
use Grafite\MissionControlLaravel\GrafiteMissionControlLaravelProvider;

class ProviderTest extends \TestCase
{
    protected function bootProvider(): void
    {
        (new GrafiteMissionControlLaravelProvider($this->app))->boot();
    }

    public function testDirectiveReturnsEmptyWhenDisabled()
    {
        Config::set('mission-control.environments', ['production']);

        $this->bootProvider();

        $compiled = app('blade.compiler')->compileString("@missionControl('abc123')");

        $this->assertStringNotContainsString('MISSION CONTROL', $compiled);
    }

    public function testDirectiveIncludesScriptWhenEnabled()
    {
        Config::set('mission-control.environments', ['testing']);
        Config::set('mission-control.log_traffic', false);
        Config::set('mission-control.log_javascript_errors', false);

        $this->bootProvider();

        $compiled = app('blade.compiler')->compileString("@missionControl('abc123')");

        $this->assertStringContainsString('MISSION CONTROL', $compiled);
        $this->assertStringContainsString('script type="module"', $compiled);
    }

    public function testDirectiveRespectsTrafficAndErrorFeatureFlags()
    {
        Config::set('mission-control.environments', ['testing']);
        Config::set('mission-control.log_traffic', true);
        Config::set('mission-control.log_javascript_errors', true);

        $this->bootProvider();

        $compiled = app('blade.compiler')->compileString("@missionControl('abc123')");

        $this->assertStringContainsString('/traffic?key=', $compiled);
        $this->assertStringContainsString('/issue?key=', $compiled);
    }

    public function testTrafficScriptIncludesBotDetection()
    {
        Config::set('mission-control.environments', ['testing']);
        Config::set('mission-control.log_traffic', true);

        $this->bootProvider();

        $compiled = app('blade.compiler')->compileString("@missionControl('abc123')");

        $this->assertStringContainsString('webdriver', $compiled);
        $this->assertStringContainsString('isTrusted', $compiled);
        $this->assertStringContainsString('"interacted"', $compiled);
        $this->assertStringContainsString('"dwell_ms"', $compiled);
        $this->assertStringContainsString('"response_ms"', $compiled);
        $this->assertStringContainsString('"load_ms"', $compiled);
        $this->assertStringContainsString('"signals"', $compiled);
        $this->assertStringContainsString('keepalive', $compiled);
    }

    public function testTrafficScriptAvoidsCorsPreflight()
    {
        Config::set('mission-control.environments', ['testing']);
        Config::set('mission-control.log_traffic', true);

        $this->bootProvider();

        $compiled = app('blade.compiler')->compileString("@missionControl('abc123')");

        $this->assertStringContainsString('text/plain;charset=UTF-8', $compiled);
        $this->assertStringNotContainsString('application/json', $compiled);
        $this->assertStringContainsString('sendBeacon', $compiled);
    }

    public function testTrafficScriptDoesNotWaitForLoad()
    {
        Config::set('mission-control.environments', ['testing']);
        Config::set('mission-control.log_traffic', true);

        $this->bootProvider();

        $compiled = app('blade.compiler')->compileString("@missionControl('abc123')");

        $this->assertStringNotContainsString("addEventListener('load'", $compiled);
        $this->assertStringNotContainsString('addEventListener("load"', $compiled);
    }

    public function testPageLoadScriptOmittedByDefault()
    {
        Config::set('mission-control.environments', ['testing']);
        Config::set('mission-control.page_load_threshold', null);

        $this->bootProvider();

        $compiled = app('blade.compiler')->compileString("@missionControl('abc123')");

        $this->assertStringContainsString('MISSION CONTROL', $compiled);
        $this->assertStringNotContainsString('exceeded the standard page load time', $compiled);
    }

    public function testPageLoadScriptIncludedWhenThresholdSet()
    {
        Config::set('mission-control.environments', ['testing']);
        Config::set('mission-control.page_load_threshold', '3');

        $this->bootProvider();

        $compiled = app('blade.compiler')->compileString("@missionControl('abc123')");

        $this->assertStringContainsString('exceeded the standard page load time', $compiled);
        $this->assertStringContainsString('sessionStorage', $compiled);
        $this->assertStringContainsString('saveData', $compiled);
        $this->assertStringContainsString('visibilitychange', $compiled);
    }

    public function testQueueListenersOnlyTrackConfiguredQueues()
    {
        Config::set('mission-control.environments', ['testing']);
        Config::set('mission-control.queues', [
            'default' => 'database',
        ]);
        Config::set('queue.connections.database.prefix', null);

        $this->bootProvider();

        Cache::forget('mission-control-initiated-database-default-jobs');
        Cache::forget('mission-control-processed-database-default-jobs');
        Cache::forget('mission-control-initiated-database-other-jobs');
        Cache::forget('mission-control-processed-database-other-jobs');

        $defaultJob = $this->fakeQueueJob('default');
        $otherJob = $this->fakeQueueJob('other');

        app('events')->dispatch(new JobProcessing('database', $defaultJob));
        app('events')->dispatch(new JobProcessed('database', $defaultJob));
        app('events')->dispatch(new JobProcessing('database', $otherJob));
        app('events')->dispatch(new JobProcessed('database', $otherJob));

        $this->assertSame(1, (int) cache('mission-control-initiated-database-default-jobs', 0));
        $this->assertSame(1, (int) cache('mission-control-processed-database-default-jobs', 0));
        $this->assertSame(0, (int) cache('mission-control-initiated-database-other-jobs', 0));
        $this->assertSame(0, (int) cache('mission-control-processed-database-other-jobs', 0));
    }

    public function testQueuePrefixIsRemovedBeforeMatchingConfiguredQueues()
    {
        Config::set('mission-control.environments', ['testing']);
        Config::set('mission-control.queues', [
            'default' => 'database',
        ]);
        Config::set('queue.connections.database.prefix', 'queues:');

        $this->bootProvider();

        Cache::forget('mission-control-initiated-database-default-jobs');
        Cache::forget('mission-control-processed-database-default-jobs');

        $prefixedJob = $this->fakeQueueJob('queues:/default');

        app('events')->dispatch(new JobProcessing('database', $prefixedJob));
        app('events')->dispatch(new JobProcessed('database', $prefixedJob));

        $this->assertSame(1, (int) cache('mission-control-initiated-database-default-jobs', 0));
        $this->assertSame(1, (int) cache('mission-control-processed-database-default-jobs', 0));
    }

    public function testQueueCountersRemainMonotonicAcrossRepeatedEvents()
    {
        Config::set('mission-control.environments', ['testing']);
        Config::set('mission-control.queues', [
            'default' => 'database',
        ]);
        Config::set('queue.connections.database.prefix', null);

        $this->bootProvider();

        Cache::forget('mission-control-initiated-database-default-jobs');
        Cache::forget('mission-control-processed-database-default-jobs');

        $job = $this->fakeQueueJob('default');

        for ($i = 0; $i < 5; $i++) {
            app('events')->dispatch(new JobProcessing('database', $job));
            app('events')->dispatch(new JobProcessed('database', $job));
        }

        $this->assertSame(5, (int) cache('mission-control-initiated-database-default-jobs', 0));
        $this->assertSame(5, (int) cache('mission-control-processed-database-default-jobs', 0));
    }

    public function testEmailListenerReportsSentMessages()
    {
        Config::set('mission-control.environments', ['testing']);
        Config::set('mission-control.log_emails', true);

        Http::fake();

        $this->bootProvider();

        app('events')->dispatch($this->fakeMessageSent());

        Http::assertSent(function ($request) {
            return str_ends_with($request->url(), '/api/emails')
                && $request->data()['to'] === ['user@example.com']
                && $request->data()['status'] === 'sent';
        });
    }

    public function testEmailListenerQueuesSentMessagesWhenEnabled()
    {
        Config::set('mission-control.environments', ['testing']);
        Config::set('mission-control.log_emails', true);
        Config::set('mission-control.email_queue.enabled', true);

        Http::fake();
        Queue::fake();

        $this->bootProvider();

        app('events')->dispatch($this->fakeMessageSent());

        Http::assertNothingSent();
        Queue::assertPushed(SendEmailRecord::class, 1);
    }

    public function testNoRoutesAreRegistered()
    {
        $uris = collect(app('router')->getRoutes()->getRoutes())->map->uri();

        $this->assertNotContains('test/performance', $uris);
    }

    public function testSlowQueriesAreReportedWithoutBindings()
    {
        Config::set('mission-control.environments', ['testing']);
        Config::set('mission-control.query_threshold', 1);
        Config::set('database.connections.slow', ['driver' => 'sqlite', 'database' => ':memory:']);
        Http::fake();
        $this->bootProvider();

        app('events')->dispatch(new QueryExecuted(
            'select * from users where email = ? and token = ?',
            ['sam@example.com', 'abc123'],
            1500,
            DB::connection('slow')
        ));

        Http::assertSentCount(1);
        Http::assertSent(function ($request) {
            $message = json_decode($request['data'], true)['message'];

            return str_contains($message, 'email = ? and token = ?')
                && str_contains($message, '1500 milliseconds on the slow connection')
                && ! str_contains($request->body(), 'sam@example.com')
                && ! str_contains($request->body(), 'abc123');
        });
    }

    public function testEmailListenerIsNotRegisteredWhenDisabled()
    {
        Config::set('mission-control.environments', ['testing']);
        Config::set('mission-control.log_emails', false);

        Http::fake();

        $this->bootProvider();

        app('events')->dispatch($this->fakeMessageSent());

        Http::assertNothingSent();
    }

    public function testLoggedExceptionsAreReported()
    {
        Config::set('mission-control.environments', ['testing']);
        Http::fake();
        $this->bootProvider();

        logger()->error('Failed', ['exception' => new Exception('Boom')]);

        Http::assertSentCount(1);
        Http::assertSent(fn ($request) => $request['type'] === 'exception');
    }

    public function testLoggedExceptionsWhichAreNotThrowableAreReportedAsLogs()
    {
        Config::set('mission-control.environments', ['testing']);
        Http::fake();
        $this->bootProvider();

        logger()->error('Failed', ['exception' => 'Boom']);

        Http::assertSentCount(1);
        Http::assertSent(fn ($request) => $request['type'] === 'log'
            && json_decode($request['data'], true)['message'] === 'Failed');
    }

    public function testScriptValuesCannotBreakOut()
    {
        Config::set('mission-control.environments', ['testing']);
        Config::set('mission-control.log_traffic', true);
        Config::set('mission-control.log_javascript_errors', true);
        Config::set('mission-control.page_load_threshold', 3);
        Config::set('mission-control.api_key', 'a"</script><?php b');

        $this->bootProvider();

        $compiled = app('blade.compiler')->compileString("@missionControl('abc123')");

        $this->assertSame(1, substr_count($compiled, '</script>'));
        $this->assertStringNotContainsString('<?php b', $compiled);
        $this->assertSame(2, substr_count($compiled, '/issue?key=a%22%3C%2Fscript%3E%3C%3Fphp%20b"'));
        $this->assertSame(1, substr_count($compiled, '/traffic?key=a%22%3C%2Fscript%3E%3C%3Fphp%20b"'));
    }

    public function testErrorScriptHandlesErrorsWithoutDetails()
    {
        Config::set('mission-control.environments', ['testing']);
        Config::set('mission-control.log_javascript_errors', true);

        $this->bootProvider();

        $compiled = app('blade.compiler')->compileString("@missionControl('abc123')");

        $this->assertStringContainsString('event.error&&event.error.stack', $compiled);
        $this->assertStringContainsString('user_agent', $compiled);
        $this->assertStringContainsString('page_size', $compiled);
    }

    protected function fakeMessageSent(): MessageSent
    {
        $message = (new \Symfony\Component\Mime\Email())
            ->from('noreply@example.com')
            ->to('user@example.com')
            ->subject('Ping')
            ->html('<p>Hello</p>');

        $sent = new \Illuminate\Mail\SentMessage(
            new \Symfony\Component\Mailer\SentMessage(
                $message,
                new \Symfony\Component\Mailer\Envelope(
                    new \Symfony\Component\Mime\Address('noreply@example.com'),
                    [new \Symfony\Component\Mime\Address('user@example.com')]
                )
            )
        );

        return new MessageSent($sent, ['mailer' => 'smtp']);
    }

    protected function fakeQueueJob(string $queue): object
    {
        return new class($queue)
        {
            protected $queue;

            public function __construct(string $queue)
            {
                $this->queue = $queue;
            }

            public function getQueue()
            {
                return $this->queue;
            }

            public function payload()
            {
                return [];
            }
        };
    }
}
