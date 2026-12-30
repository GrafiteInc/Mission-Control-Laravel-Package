<?php

namespace Grafite\MissionControlLaravel;

use Grafite\MissionControl\NotifyService;

class Notify
{
    public $notifyService;

    public function __construct()
    {
        $this->notifyService = ServiceFactory::make(NotifyService::class);
    }

    public function send($title, $tag, $message)
    {
        return $this->notifyService->send($title, $tag, $message);
    }
}
