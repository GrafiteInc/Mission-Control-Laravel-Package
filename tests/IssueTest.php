<?php

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Config;
use Grafite\MissionControlLaravel\Issue;

class IssueTest extends TestCase
{
    public function setUp(): void
    {
        parent::setUp();

        Http::fake();

        $this->service = app(Issue::class);
    }

    public function testIssue()
    {
        $response = $this->service->log('testing', 'info');

        $this->assertTrue($response);
    }

    public function testException()
    {
        $response = false;

        try {
            throw new \Exception("This is a test", 1);
        } catch (\Exception $e) {
            $response = $this->service->exception($e);
        }

        $this->assertTrue($response);
    }

    protected function failedQuery(): QueryException
    {
        return new QueryException(
            'mysql',
            'select * from `users` where `email` = ? and `token` = ?',
            ['sam@example.com', 'abc123'],
            new PDOException('SQLSTATE[42S02]: Table not found')
        );
    }

    protected function reportedMessage(): string
    {
        [$request] = Http::recorded()->last();

        $this->assertStringNotContainsString('sam@example.com', $request->body());
        $this->assertStringNotContainsString('abc123', $request->body());

        return json_decode($request['data'], true)['exception_content'];
    }

    public function testBindingsOfFailedQueriesAreNotSent()
    {
        $exception = $this->failedQuery();
        $this->assertStringContainsString('sam@example.com', $exception->getMessage());

        Config::set('mission-control.issues.source', false);
        $this->assertTrue(app(Issue::class)->exception($exception));

        $this->assertSame(
            'SQLSTATE[42S02]: Table not found (Connection: mysql, SQL: select * from `users` where `email` = ? and `token` = ?)',
            $this->reportedMessage()
        );
    }

    public function testBindingsAreNotSentWhenAnotherExceptionRepeatsThem()
    {
        $query = $this->failedQuery();
        $exception = new Exception($query->getMessage() . ' (View: users.blade.php)', 0, new Exception('Between', 0, $query));

        Config::set('mission-control.issues.source', false);
        $this->assertTrue(app(Issue::class)->exception($exception));

        $message = $this->reportedMessage();
        $this->assertStringContainsString('`email` = ?', $message);
        $this->assertStringEndsWith('(View: users.blade.php)', $message);
    }

    public function testOtherExceptionMessagesAreKept()
    {
        app(Issue::class)->exception(new Exception('Is this 100% fine?', 0, new Exception('Cause')));

        $this->assertSame('Is this 100% fine?', $this->reportedMessage());
    }
}
