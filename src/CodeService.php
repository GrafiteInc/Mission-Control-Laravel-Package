<?php

namespace Grafite\MissionControlLaravel;

use Grafite\MissionControl\AbstractReportingService;

class CodeService extends AbstractReportingService
{
    /**
     * Send code scan results to Mission Control.
     * Payload should include scan_type field.
     *
     * @param  array  $payload
     * @return bool Whether Mission Control accepted the report.
     *
     * @throws \Exception When the token or key is missing.
     */
    public function send(array $payload): bool
    {
        return $this->deliver('code/analysis', [
            'data' => $payload,
        ]);
    }
}
