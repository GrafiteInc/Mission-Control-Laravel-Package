<?php

namespace Grafite\MissionControlLaravel\Commands;

use Illuminate\Console\Command;
use Grafite\MissionControlLaravel\ServiceFactory;
use Grafite\MissionControl\DependencyService;

class Dependencies extends Command
{
    public $statsService;

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'mission-control:dependencies';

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

        $this->statsService = ServiceFactory::make(DependencyService::class);
    }

    /**
     * Execute the console command.
     *
     * @return mixed
     */
    public function handle()
    {
        $action = 'App\\Actions\\AppDependencies';

        if (! app()->bound($action) && ! class_exists($action)) {
            $this->info("No {$action} action found.");

            return 0;
        }

        try {
            $sent = $this->statsService->send(app($action)->handle()->toArray());
        } catch (\Throwable $th) {
            $this->error('Failed to collect the dependencies: ' . $th->getMessage());

            return 1;
        }

        if (! $sent) {
            $this->error('Failed to send the dependencies, see the PHP error log.');

            return 1;
        }

        return 0;
    }
}
