<?php

namespace Grafite\MissionControlLaravel\Commands;

use Illuminate\Console\Command;
use Grafite\MissionControlLaravel\ServiceFactory;
use Illuminate\Support\Facades\DB;
use Grafite\MissionControl\QueueService;

class QueueStats extends Command
{
    public $queueService;

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'mission-control:queue';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Reports data back to Mission Control';

    /**
     * Create a new Report instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();

        $this->queueService = ServiceFactory::make(QueueService::class);
    }

    /**
     * Execute the console command.
     *
     * @return mixed
     */
    public function handle()
    {
        $stats = [];

        foreach (config('mission-control.queues') as $queue => $connection) {
            $stats[$connection][$queue]['processed_jobs'] = 0;
            $stats[$connection][$queue]['initiated_jobs'] = 0;

            $cacheNameProcessed = 'mission-control-processed-'.$connection.'-'.$queue.'-jobs';
            $cacheNameInitiated = 'mission-control-initiated-'.$connection.'-'.$queue.'-jobs';

            $stats[$connection][$queue]['processed_jobs'] += cache()->pull($cacheNameProcessed, 0);
            $stats[$connection][$queue]['initiated_jobs'] += cache()->pull($cacheNameInitiated, 0);

            $stats[$connection][$queue]['failed_jobs'] = DB::connection(config('queue.failed.database'))
                ->table(config('queue.failed.table'))
                ->where('queue', 'like', "%$queue%")
                ->where('connection', $connection)
                ->count();

            $stats[$connection][$queue]['current_size'] = app('queue')->connection($connection)->size($queue);
        }

        if (! $this->queueService->send($stats)) {
            $this->restoreCounters($stats);
            $this->error('Failed to send the queue stats, see the PHP error log.');

            return 1;
        }

        return 0;
    }

    /**
     * Put back the counters which were not delivered, so that the next run
     * reports them. They are added to any jobs counted in the meantime.
     */
    protected function restoreCounters(array $stats): void
    {
        $ttl = now()->addDays(2)->endOfDay();

        foreach ($stats as $connection => $queues) {
            foreach ($queues as $queue => $values) {
                foreach (['processed', 'initiated'] as $counter) {
                    $count = (int) $values["{$counter}_jobs"];

                    if ($count === 0) {
                        continue;
                    }

                    $cacheName = "mission-control-{$counter}-{$connection}-{$queue}-jobs";

                    cache()->add($cacheName, 0, $ttl);
                    cache()->increment($cacheName, $count);
                }
            }
        }
    }
}
