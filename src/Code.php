<?php

namespace Grafite\MissionControlLaravel;

class Code
{
    public $codeService;

    public function __construct()
    {
        $this->codeService = ServiceFactory::make(CodeService::class);
    }

    public function send(array $payload)
    {
        return $this->codeService->send($payload);
    }
}
