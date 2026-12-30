<?php

namespace Grafite\MissionControlLaravel;

use Grafite\MissionControl\DependencyService;

class Dependencies
{
    public $dependencyService;

    public function __construct()
    {
        $this->dependencyService = ServiceFactory::make(DependencyService::class);
    }

    public function send($payload)
    {
        return $this->dependencyService->send($payload);
    }
}
