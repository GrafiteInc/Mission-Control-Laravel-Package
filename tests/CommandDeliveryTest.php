<?php

use Illuminate\Support\Facades\Process;
use PHPUnit\Framework\Attributes\DataProvider;

class CommandDeliveryTest extends TestCase
{
    protected function bindAction(string $name, callable $handle): void
    {
        $this->app->bind("App\\Actions\\{$name}", fn () => new class($handle)
        {
            public function __construct(protected $handle)
            {
            }

            public function handle()
            {
                return ($this->handle)();
            }
        });
    }

    public static function outages(): array
    {
        return ['server error' => [500], 'rejected' => [422], 'unreachable' => [null]];
    }

    #[DataProvider('outages')]
    public function testNotifyFails(?int $status)
    {
        $this->fakeOutage($status);

        $this->artisan('mission-control:notify', ['title' => 'a', 'content' => 'b', 'tag' => 'c'])
            ->expectsOutput('Failed to send.')
            ->assertExitCode(1);
    }

    public static function actions(): array
    {
        return [
            ['mission-control:stats', 'AppStats', 'stats'],
            ['mission-control:dependencies', 'AppDependencies', 'dependencies'],
        ];
    }

    #[DataProvider('actions')]
    public function testActionResultsAreSent(string $command, string $action, string $type)
    {
        Http::fake();
        $this->bindAction($action, fn () => collect(['users' => 5]));

        $this->artisan($command)->assertExitCode(0);

        Http::assertSent(fn ($request) => $request['type'] === $type && $request['data'] === ['users' => 5]);
    }

    #[DataProvider('actions')]
    public function testActionDeliveryFailureFailsTheCommand(string $command, string $action, string $name)
    {
        $this->fakeOutage(500);
        $this->bindAction($action, fn () => collect(['users' => 5]));

        $this->artisan($command)
            ->expectsOutput("Failed to send the {$name}, see the PHP error log.")
            ->assertExitCode(1);
    }

    #[DataProvider('actions')]
    public function testActionErrorsAreShown(string $command, string $action, string $name)
    {
        Http::fake();
        $this->bindAction($action, fn () => throw new Exception('No such table'));

        $this->artisan($command)
            ->expectsOutput("Failed to collect the {$name}: No such table")
            ->assertExitCode(1);

        Http::assertNothingSent();
    }

    #[DataProvider('actions')]
    public function testMissingActionIsNotAFailure(string $command, string $action)
    {
        Http::fake();

        $this->artisan($command)
            ->expectsOutput("No App\\Actions\\{$action} action found.")
            ->assertExitCode(0);
    }

    public function testRebootRequiredFails()
    {
        $this->fakeOutage(500);

        $this->artisan('mission-control:reboot-required', ['--path' => __FILE__])->assertExitCode(1);
    }

    public function testVirusScanFails()
    {
        $this->fakeOutage(500);
        Process::fake();

        $this->artisan('mission-control:virus-scan')->assertExitCode(1);
    }
}
