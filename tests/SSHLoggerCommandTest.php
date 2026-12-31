<?php

use Illuminate\Support\Facades\Config;

class SSHLoggerCommandTest extends TestCase
{
    protected $home;

    protected $originalHome;

    public function setUp(): void
    {
        parent::setUp();

        $this->originalHome = getenv('HOME');
        $this->home = sys_get_temp_dir() . '/mission-control-' . bin2hex(random_bytes(6));

        mkdir($this->home);
        putenv("HOME={$this->home}");

        Config::set('mission-control.api_uuid', 'project-one');
        Config::set('mission-control.url', 'https://missioncontrolapp.io');
    }

    public function tearDown(): void
    {
        putenv($this->originalHome === false ? 'HOME' : "HOME={$this->originalHome}");

        if (file_exists("{$this->home}/.bashrc")) {
            unlink("{$this->home}/.bashrc");
        }

        rmdir($this->home);

        parent::tearDown();
    }

    protected function bashrc(?string $contents = null): string
    {
        if (! is_null($contents)) {
            file_put_contents("{$this->home}/.bashrc", $contents);
        }

        return file_get_contents("{$this->home}/.bashrc");
    }

    /**
     * What earlier versions appended to the file.
     */
    protected static function oldSnippet(string $uuid, string $options, string $content): string
    {
        return <<<EOL
        if [[ -n \$SSH_CONNECTION ]] ; then
            curl {$options}--location --request POST 'https://missioncontrolapp.io/api/webhook/{$uuid}/notify?key=old' \
            --header 'Content-Type: application/json' \
            --data-raw '{
                "title": "SSH Access",
                "content": "{$content}",
                "tag": "security:ssh"
            }'
        fi
        EOL;
    }

    public function testWebhookCannotHoldUpTheLogin()
    {
        $this->artisan('mission-control:ssh-logger')->assertExitCode(0);

        $contents = $this->bashrc();

        $this->assertStringContainsString('--connect-timeout 2 --max-time 5', $contents);
        $this->assertStringContainsString('< /dev/null > /dev/null 2>&1 & )', $contents);
        $this->assertStringContainsString('/api/webhook/project-one/notify?key=testing', $contents);

        exec('bash -n ' . escapeshellarg("{$this->home}/.bashrc") . ' 2>&1', $output, $status);
        $this->assertSame(0, $status, implode("\n", $output));
    }

    public function testRunningAgainReplacesTheSnippet()
    {
        $this->bashrc("export FOO=bar");

        $this->artisan('mission-control:ssh-logger')->assertExitCode(0);
        $first = $this->bashrc();
        $this->bashrc($first . "alias ll='ls -la'\n");

        Config::set('mission-control.api_key', 'rotated');
        $this->artisan('mission-control:ssh-logger')->assertExitCode(0);
        $contents = $this->bashrc();

        $this->assertStringStartsWith("export FOO=bar\n", $contents);
        $this->assertStringContainsString("alias ll='ls -la'\n", $contents);
        $this->assertSame(1, substr_count($contents, 'curl'));
        $this->assertStringContainsString('key=rotated', $contents);
        $this->assertStringNotContainsString('key=testing', $contents);

        $this->artisan('mission-control:ssh-logger')->assertExitCode(0);
        $this->assertSame($contents, $this->bashrc());
    }

    public function testSnippetsOfEarlierVersionsAreReplaced()
    {
        $via = 'CI tooling or Manual Access for maintenance via: \'"$SSH_CLIENT"\'';

        // They were appended without a new line in between.
        $this->bashrc(
            'export FOO=bar'
            . self::oldSnippet('project-one', '', 'CI tooling or Manual Access for maintenance.')
            . self::oldSnippet('project-one', '', $via)
            . self::oldSnippet('project-one', '--silent --output /dev/null ', $via)
        );

        $this->artisan('mission-control:ssh-logger')->assertExitCode(0);

        $contents = $this->bashrc();

        $this->assertStringStartsWith("export FOO=bar\n# >>> mission-control", $contents);
        $this->assertSame(1, substr_count($contents, 'curl'));
        $this->assertStringNotContainsString('key=old', $contents);
    }

    public function testSnippetsOfOtherProjectsAreKept()
    {
        $old = self::oldSnippet('project-three', '--silent --output /dev/null ', 'CI tooling or Manual Access for maintenance.');
        $this->bashrc($old . "\n");

        $this->artisan('mission-control:ssh-logger')->assertExitCode(0);
        Config::set('mission-control.api_uuid', 'project-two');
        $this->artisan('mission-control:ssh-logger')->assertExitCode(0);
        $this->artisan('mission-control:ssh-logger')->assertExitCode(0);

        $contents = $this->bashrc();

        $this->assertStringContainsString($old, $contents);
        $this->assertSame(1, substr_count($contents, '/webhook/project-one/'));
        $this->assertSame(1, substr_count($contents, '/webhook/project-two/'));
    }

    public function testContentIsKeptWhenTheEndMarkerIsMissing()
    {
        $this->bashrc("# >>> mission-control ssh-logger project-one >>>\nexport FOO=bar\n");

        $this->artisan('mission-control:ssh-logger')->assertExitCode(0);
        $this->artisan('mission-control:ssh-logger')->assertExitCode(0);

        $this->assertStringContainsString("export FOO=bar\n", $this->bashrc());
        $this->assertSame(1, substr_count($this->bashrc(), 'curl'));
    }
}
