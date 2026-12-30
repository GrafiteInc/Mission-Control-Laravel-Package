<?php

namespace Grafite\MissionControlLaravel;

use Grafite\MissionControl\StatsService;

class Stats
{
    public $statsService;

    public function __construct()
    {
        $this->statsService = ServiceFactory::make(StatsService::class);
    }

    public function send($payload)
    {
        return $this->statsService->send($payload);
    }
}
