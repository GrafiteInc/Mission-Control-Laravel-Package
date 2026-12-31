<?php

use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Grafite\MissionControlLaravel\Commands\QueueStats;

class QueueStatsCommandTest extends \TestCase
{
    public function setUp(): void
    {
        parent::setUp();

        Config::set('database.default', 'sqlite');
        Config::set('database.connections.sqlite', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);
        Config::set('queue.failed.database', 'sqlite');
        Config::set('queue.failed.table', 'failed_jobs');
        Config::set('mission-control.queues', [
            'sync' => 'sync',
        ]);

        DB::connection('sqlite')->getSchemaBuilder()->create('failed_jobs', function ($table) {
            $table->increments('id');
            $table->string('connection');
            $table->string('queue');
        });
    }

    public function testHandlePullsAndClearsCounters()
    {
        Cache::put('mission-control-processed-sync-sync-jobs', 5, now()->addMinute());
        Cache::put('mission-control-initiated-sync-sync-jobs', 9, now()->addMinute());

        DB::connection('sqlite')->table('failed_jobs')->insert([
            'connection' => 'sync',
            'queue' => 'sync',
        ]);

        $sentStats = null;

        $command = app(QueueStats::class);
        $command->queueService = new class($sentStats)
        {
            public $sentStats;

            public function __construct(&$sentStats)
            {
                $this->sentStats = &$sentStats;
            }

            public function send($stats)
            {
                $this->sentStats = $stats;

                return true;
            }
        };

        $result = $command->handle();

        $this->assertIsArray($sentStats);
        $this->assertSame(0, $result);
        $this->assertSame(5, $sentStats['sync']['sync']['processed_jobs']);
        $this->assertSame(9, $sentStats['sync']['sync']['initiated_jobs']);
        $this->assertSame(1, $sentStats['sync']['sync']['failed_jobs']);
        $this->assertNull(cache('mission-control-processed-sync-sync-jobs'));
        $this->assertNull(cache('mission-control-initiated-sync-sync-jobs'));
    }

    public function testHandleDefaultsToZeroWhenCountersAreMissing()
    {
        $sentStats = null;

        $command = app(QueueStats::class);
        $command->queueService = new class($sentStats)
        {
            public $sentStats;

            public function __construct(&$sentStats)
            {
                $this->sentStats = &$sentStats;
            }

            public function send($stats)
            {
                $this->sentStats = $stats;

                return true;
            }
        };

        $command->handle();

        $this->assertIsArray($sentStats);
        $this->assertSame(0, $sentStats['sync']['sync']['processed_jobs']);
        $this->assertSame(0, $sentStats['sync']['sync']['initiated_jobs']);
        $this->assertSame(0, $sentStats['sync']['sync']['failed_jobs']);
    }

    public function testCountersAreRestoredWhenDeliveryFails()
    {
        $this->fakeOutage(500);

        Cache::put('mission-control-processed-sync-sync-jobs', 5, now()->addMinute());

        $this->artisan('mission-control:queue')->assertExitCode(1);

        $this->assertSame(5, (int) cache('mission-control-processed-sync-sync-jobs'));
        $this->assertNull(cache('mission-control-initiated-sync-sync-jobs'));
    }

    public function testRestoredCountersKeepJobsCountedInTheMeantime()
    {
        ini_set('error_log', '/dev/null');

        Cache::put('mission-control-processed-sync-sync-jobs', 5, now()->addMinute());

        Http::fake(function () {
            Cache::put('mission-control-processed-sync-sync-jobs', 2, now()->addMinute());

            return Http::response([], 422);
        });

        $this->artisan('mission-control:queue')->assertExitCode(1);

        $this->assertSame(7, (int) cache('mission-control-processed-sync-sync-jobs'));
    }

    protected function failedJobCounts(): array
    {
        Http::fake();

        $this->artisan('mission-control:queue')->assertExitCode(0);

        $stats = Http::recorded()->last()[0]['data'];

        return array_map(fn ($queues) => array_map(fn ($queue) => $queue['failed_jobs'], $queues), $stats);
    }

    protected function addFailedJobs(array $jobs): void
    {
        foreach ($jobs as [$connection, $queue]) {
            DB::connection('sqlite')->table('failed_jobs')->insert(compact('connection', 'queue'));
        }
    }

    public function testFailedJobsOfEveryQueueAreCountedWithOneQuery()
    {
        Config::set('queue.connections.other', ['driver' => 'sync']);
        Config::set('mission-control.queues', [
            'default' => 'sync',
            'emails' => 'other',
            'empty' => 'sync',
        ]);

        $this->addFailedJobs([
            ['sync', 'default'],
            ['sync', 'default'],
            ['sync', 'default-high'],
            ['sync', 'emails'],
            ['other', 'emails'],
            ['other', 'default'],
        ]);

        DB::connection('sqlite')->enableQueryLog();

        $this->assertSame([
            'sync' => ['default' => 2, 'empty' => 0],
            'other' => ['emails' => 1],
        ], $this->failedJobCounts());

        $queries = DB::connection('sqlite')->getQueryLog();

        $this->assertCount(1, $queries);
        $this->assertStringNotContainsString('like', $queries[0]['query']);
    }

    public function testFailedJobsStoredWithTheQueueUrlAreCounted()
    {
        $sqs = 'https://sqs.us-east-1.amazonaws.com/123';

        Queue::extend('fake-sqs', fn () => new class($sqs) implements \Illuminate\Queue\Connectors\ConnectorInterface
        {
            public function __construct(protected $prefix)
            {
            }

            public function connect(array $config)
            {
                return new class($this->prefix) extends \Illuminate\Queue\NullQueue
                {
                    public function __construct(protected $prefix)
                    {
                    }

                    public function getQueue($queue)
                    {
                        return "{$this->prefix}/{$queue}-production";
                    }
                };
            }
        });

        Config::set('queue.connections.sqs', ['driver' => 'fake-sqs']);
        Config::set('mission-control.queues', ['default' => 'sqs']);

        $this->addFailedJobs([
            ['sqs', "{$sqs}/default-production"],
            ['sqs', 'default'],
            ['sqs', "{$sqs}/default-high-production"],
        ]);

        $this->assertSame(['sqs' => ['default' => 2]], $this->failedJobCounts());
    }
}
