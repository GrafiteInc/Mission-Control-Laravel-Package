<?php

namespace Grafite\MissionControlLaravel\Commands;

use Illuminate\Console\Command;
use Grafite\MissionControlLaravel\ServiceFactory;
use Grafite\MissionControl\StatsService;

class Stats extends Command
{
    public $statsService;

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'mission-control:stats';

    /**µ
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

        $this->statsService = ServiceFactory::make(StatsService::class);
    }

    /**
     * Execute the console command.
     *
     * @return mixed
     */
    public function handle()
    {
        $action = 'App\\Actions\\AppStats';

        if (! app()->bound($action) && ! class_exists($action)) {
            $this->info("No {$action} action found.");

            return 0;
        }

        try {
            $sent = $this->statsService->send(app($action)->handle()->toArray());
        } catch (\Throwable $th) {
            $this->error('Failed to collect the stats: ' . $th->getMessage());

            return 1;
        }

        if (! $sent) {
            $this->error('Failed to send the stats, see the PHP error log.');

            return 1;
        }

        return 0;
    }
}
