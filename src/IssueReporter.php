<?php

namespace Grafite\MissionControlLaravel;

use Throwable;
use Grafite\MissionControl\IssueService;
use Illuminate\Database\QueryException;

/**
 * Keeps values which only a Laravel application knows
 * to be sensitive out of the reports.
 */
class IssueReporter extends IssueService
{
    /**
     * Collect data and set report details.
     *
     * @param  \Throwable  $exception
     * @return array<string, mixed>
     */
    public function processException(Throwable $exception)
    {
        $report = parent::processException($exception);
        $message = $this->withoutBindings($exception);

        if ($message === $exception->getMessage()) {
            return $report;
        }

        $data = json_decode((string) $report['data'], true);

        // Nothing could be collected, so there is nothing to remove either.
        if (! is_array($data)) {
            return $report;
        }

        $data['exception_content'] = $message;
        $report['data'] = json_encode($data, JSON_INVALID_UTF8_SUBSTITUTE);

        return $report;
    }

    /**
     * Redact the sensitive values of request input, including nested ones.
     *
     * @param  array<array-key, mixed>  $input
     * @return array<array-key, mixed>
     */
    public function redactInput(array $input): array
    {
        foreach ($input as $name => $value) {
            if ($this->isSensitiveParameter((string) $name)) {
                $input[$name] = self::REDACTED;
            } elseif (is_array($value)) {
                $input[$name] = $this->redactInput($value);
            }
        }

        return $input;
    }

    /**
     * Get the exception's message without the values of any failed query.
     *
     * Laravel writes the bindings into the message of a QueryException, and
     * exceptions which wrap it (ex. from a view) can repeat that message.
     */
    protected function withoutBindings(Throwable $exception): string
    {
        $message = $exception->getMessage();
        $current = $exception;

        do {
            if ($current instanceof QueryException) {
                $reason = $current->getPrevious()?->getMessage() ?? 'Query failed';

                $message = str_replace(
                    $current->getMessage(),
                    "{$reason} (Connection: {$current->getConnectionName()}, SQL: {$current->getSql()})",
                    $message
                );
            }
        } while ($current = $current->getPrevious());

        return $message;
    }
}
