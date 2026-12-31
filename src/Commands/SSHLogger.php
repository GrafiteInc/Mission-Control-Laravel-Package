<?php

namespace Grafite\MissionControlLaravel\Commands;

use Illuminate\Console\Command;

class SSHLogger extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'mission-control:ssh-logger';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Adds a webhook to the bashrc file, or updates it.';

    /**
     * Execute the console command.
     *
     * @return mixed
     */
    public function handle()
    {
        $path = getenv('HOME') . '/.bashrc';
        $contents = '';

        if (file_exists($path)) {
            $contents = is_readable($path) ? file_get_contents($path) : false;
        }

        if ($contents !== false) {
            $contents = $this->withoutSnippets($contents);
        }

        if (! is_string($contents)) {
            $this->error("Failed to read {$path}, it was not changed.");

            return 1;
        }

        if ($contents !== '' && ! str_ends_with($contents, "\n")) {
            $contents .= "\n";
        }

        if (@file_put_contents($path, $contents . $this->snippet() . "\n", LOCK_EX) === false) {
            $this->error("Failed to write to {$path}.");

            return 1;
        }

        $this->info('SSH Logger has been added to your .bashrc file.');

        return 0;
    }

    /**
     * The webhook call. It runs in the background with a time limit,
     * so that it never holds up the login.
     */
    protected function snippet(): string
    {
        $key = config('mission-control.api_key', null);
        $uuid = config('mission-control.api_uuid', null);
        $url = config('mission-control.url', null);

        [$start, $end] = $this->markers();

        return <<<EOL
        {$start}
        if [[ -n \$SSH_CONNECTION ]] ; then
            ( curl --silent --connect-timeout 2 --max-time 5 --location --request POST '{$url}/api/webhook/{$uuid}/notify?key={$key}' \
            --header 'Content-Type: application/json' \
            --data-raw '{
                "title": "SSH Access",
                "content": "CI tooling or Manual Access for maintenance via: '"\$SSH_CLIENT"'",
                "tag": "security:ssh"
            }' < /dev/null > /dev/null 2>&1 & )
        fi
        {$end}
        EOL;
    }

    /**
     * The lines around the snippet. Applications can share a
     * server, so each project has a snippet of its own.
     *
     * @return array{string, string}
     */
    protected function markers(): array
    {
        $uuid = config('mission-control.api_uuid', null);

        return [
            "# >>> mission-control ssh-logger {$uuid} >>>",
            "# <<< mission-control ssh-logger {$uuid} <<<",
        ];
    }

    /**
     * Remove this project's snippets, including those from
     * versions which did not have markers or a time limit.
     *
     * @return string|null Null when the contents could not be searched.
     */
    protected function withoutSnippets(string $contents): ?string
    {
        [$start, $end] = array_map(fn ($marker) => preg_quote($marker, '~'), $this->markers());
        $uuid = preg_quote((string) config('mission-control.api_uuid', null), '~');

        return preg_replace([
            // Stops at another start, in case someone removed the end.
            "~^{$start}\n(?:(?!# >>> |{$end}).*\n)*{$end}(?:\n|\z)~m",
            <<<REGEX
            ~if \[\[ -n \\\$SSH_CONNECTION \]\] ; then
                curl (?:--silent --output /dev/null )?--location --request POST '[^'\n]*/api/webhook/{$uuid}/notify\?key=[^'\n]*' \\\\
                --header 'Content-Type: application/json' \\\\
                --data-raw '\{
                    "title": "SSH Access",
                    "content": "CI tooling or Manual Access for maintenance[^\n]*",
                    "tag": "security:ssh"
                \}'
            fi\n?~
            REGEX,
        ], '', $contents);
    }
}
