<?php

namespace Grafite\MissionControlLaravel\Jobs;

use RuntimeException;
use Illuminate\Bus\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Grafite\MissionControlLaravel\Email;

/**
 * Encrypted, because the record contains the body and recipients of an email.
 */
class SendEmailRecord implements ShouldQueue, ShouldBeEncrypted
{
    use InteractsWithQueue;
    use Queueable;

    /**
     * The number of times the job may be attempted.
     */
    public int $tries = 3;

    /**
     * Seconds the job can run before timing out.
     */
    public int $timeout = 30;

    public function __construct(public array $payload)
    {
    }

    /**
     * Seconds to wait before each of the retries.
     *
     * @return array<int, int>
     */
    public function backoff(): array
    {
        return [10, 60];
    }

    /**
     * Execute the job.
     */
    public function handle(Email $email): void
    {
        if ($email->send($this->payload)) {
            return;
        }

        // Throwing would report an issue for every attempt during an outage.
        if ($this->attempts() < $this->tries) {
            $this->release($this->backoff()[$this->attempts() - 1] ?? 60);

            return;
        }

        $this->fail(new RuntimeException('Mission Control did not receive the email record.'));
    }
}
