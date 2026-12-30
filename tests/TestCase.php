<?php

use Illuminate\Support\Facades\Config;
use Grafite\MissionControl\AbstractReportingService;
use Orchestra\Testbench\TestCase as OrchestraTestCase;

class TestCase extends OrchestraTestCase
{
    protected $app;

    protected function getEnvironmentSetUp($app)
    {
        $app->make('Illuminate\Contracts\Http\Kernel');
    }

    protected function getPackageProviders($app)
    {
        return [
            \Grafite\MissionControlLaravel\GrafiteMissionControlLaravelProvider::class,
        ];
    }

    protected function getPackageAliases($app)
    {
        return [];
    }

    public function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware();

        Config::set('mission-control.api_token', 'testing');
        Config::set('mission-control.api_key', 'testing');
    }

    public function tearDown(): void
    {
        // This is static, so it would leak into the other tests.
        AbstractReportingService::deferUsing(null);

        parent::tearDown();
    }

    /**
     * Have Mission Control answer with an error, or not at all.
     */
    protected function fakeOutage(?int $status = null): void
    {
        // Failures are written to the PHP error log.
        ini_set('error_log', '/dev/null');

        Http::fake(function () use ($status) {
            if (is_null($status)) {
                throw new \Illuminate\Http\Client\ConnectionException('Connection refused');
            }

            return Http::response([], $status);
        });
    }
}
