<?php

namespace Grafite\MissionControlLaravel;

use Grafite\MissionControl\IssueService;
use Grafite\MissionControl\AbstractReportingService;

class ServiceFactory
{
    /**
     * Seconds which sending can take, including any retries.
     */
    const TIMEOUT = 5;

    /**
     * Seconds to wait for each connection.
     */
    const CONNECT_TIMEOUT = 2;

    /**
     * Create a reporting service using the application's config.
     *
     * @template T of AbstractReportingService
     *
     * @param  class-string<T>  $service
     * @return T
     */
    public static function make(string $service): AbstractReportingService
    {
        $instance = new $service(
            config('mission-control.api_token', null),
            config('mission-control.api_key', null)
        );

        $instance->withTimeout(
            self::seconds('mission-control.delivery.timeout', self::TIMEOUT),
            self::seconds('mission-control.delivery.connect_timeout', self::CONNECT_TIMEOUT)
        );

        if ($instance instanceof IssueService) {
            $instance->allowHeaders((array) config('mission-control.issues.headers', []));
            $instance->redactParameters((array) config('mission-control.issues.redact', []));

            if (! config('mission-control.issues.source', true)) {
                $instance->withoutSource();
            }
        }

        return $instance;
    }

    /**
     * Services refuse limits which are not above zero, and a mistake
     * in the config should not stop the application from reporting.
     */
    protected static function seconds(string $key, int $default): float
    {
        $seconds = config($key);

        return is_numeric($seconds) && $seconds > 0 ? (float) $seconds : $default;
    }
}
