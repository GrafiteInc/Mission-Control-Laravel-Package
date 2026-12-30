<?php

namespace Grafite\MissionControlLaravel\Commands;

use Grafite\MissionControl\IssueService;
use Grafite\MissionControl\PerformanceService;
use Illuminate\Console\Command;
use Grafite\MissionControlLaravel\ServiceFactory;

class Report extends Command
{
    public $performanceService;

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'mission-control:report';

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

        $this->performanceService = ServiceFactory::make(PerformanceService::class);
        $this->performanceService->issueService = ServiceFactory::make(IssueService::class);
    }

    /**
     * Execute the console command.
     *
     * @return mixed
     */
    public function handle()
    {
        if (! $this->performanceService->sendPerformance()) {
            $this->error('Failed to measure or send the server performance, see the PHP error log.');

            return 1;
        }

        return 0;
    }
}
