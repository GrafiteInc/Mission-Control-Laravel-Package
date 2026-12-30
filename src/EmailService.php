<?php

namespace Grafite\MissionControlLaravel;

use Grafite\MissionControl\AbstractReportingService;

class EmailService extends AbstractReportingService
{
    /**
     * Send an email record to Mission Control.
     * The payload is posted flat, the endpoint validates its top level keys.
     *
     * @param  array  $payload
     * @return bool Whether Mission Control accepted the report.
     *
     * @throws \Exception When the token or key is missing.
     */
    public function send(array $payload): bool
    {
        return $this->deliver('emails', $payload);
    }
}
