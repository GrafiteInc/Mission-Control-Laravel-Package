<?php

use Grafite\MissionControlLaravel\Commands\Report;
use Grafite\MissionControl\Analyzers\PerformanceAnalyzer;

class ReportTest extends TestCase
{
    protected function mockAnalyzer()
    {
        // Measuring takes 5 seconds, and needs commands which macOS does not have.
        $analyzer = Mockery::mock(PerformanceAnalyzer::class);
        $analyzer->shouldReceive('getStorage')->andReturn(50.0);
        $analyzer->shouldReceive('getCpu')->andReturn(10);

        // Commands are created once per application, and keep their service.
        $this->app->resolving(Report::class, function ($command) use ($analyzer) {
            $command->performanceService->performanceAnalyzer = $analyzer;
        });

        return $analyzer;
    }

    public function testReport()
    {
        Http::fake();
        $this->mockAnalyzer()->shouldReceive('getMemory')->andReturn(40.0);

        $this->artisan('mission-control:report')->assertExitCode(0);

        Http::assertSent(function ($request) {
            return str_ends_with($request->url(), '/api/performance')
                && $request['cpu'] === 10
                && $request['memory'] == 40;
        });
    }

    public function testFailedDeliveryFailsTheCommand()
    {
        $this->fakeOutage(500);
        $this->mockAnalyzer()->shouldReceive('getMemory')->andReturn(40.0);

        $this->artisan('mission-control:report')->assertExitCode(1);
    }

    public function testFailedMeasurementIsReportedAsAnIssue()
    {
        ini_set('error_log', '/dev/null');
        Http::fake();
        $this->mockAnalyzer()->shouldReceive('getMemory')->andThrow(new Exception('No free command'));

        $this->artisan('mission-control:report')->assertExitCode(1);

        Http::assertSentCount(1);
        Http::assertSent(fn ($request) => str_ends_with($request->url(), '/api/issue'));
    }
}
