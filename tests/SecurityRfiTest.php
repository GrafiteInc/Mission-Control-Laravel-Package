<?php

use Illuminate\Support\Facades\Config;
use PHPUnit\Framework\Attributes\DataProvider;
use Grafite\MissionControlLaravel\Security;
use Illuminate\Http\Request;

class SecurityRfiTest extends \TestCase
{
    public function testMatchUsesSanitizedUrlForRfiCheck()
    {
        $service = new class extends Security
        {
            public $checkedValue;

            protected function checkContent($value)
            {
                $this->checkedValue = $value;

                return true;
            }
        };

        $request = Request::create('/test', 'GET');
        $request->server->set('HTTP_HOST', 'safe.example');

        $result = $service->match('rfi', '#(http|ftp){1,1}(s){0,1}://.*#i', 'http://evil.example/payload.php', $request);

        $this->assertTrue((bool) $result);
        $this->assertSame('http://evil.example/payload.php', $service->checkedValue);
    }

    public function testMatchChecksRfiInNestedArrays()
    {
        $service = new class extends Security
        {
            public $checkedValue;

            protected function checkContent($value)
            {
                $this->checkedValue = $value;

                return true;
            }
        };

        $request = Request::create('/test', 'POST', [
            'payload' => [
                'url' => 'https://evil.example/loader.php',
            ],
        ]);
        $request->server->set('HTTP_HOST', 'safe.example');

        $result = $service->match(
            'rfi',
            '#(http|ftp){1,1}(s){0,1}://.*#i',
            $request->input(),
            $request
        );

        $this->assertTrue((bool) $result);
        $this->assertSame('https://evil.example/loader.php', $service->checkedValue);
    }

    public function testCheckContentReturnsFalseForInvalidUrl()
    {
        $service = app(Security::class);

        $method = new \ReflectionMethod(Security::class, 'checkContent');
        $method->setAccessible(true);

        $result = $method->invoke($service, 'not-a-url');

        $this->assertFalse($result);
    }

    protected function matchesRfi($input): bool
    {
        $request = Request::create('https://safe.example/test', 'POST');

        return (bool) app(Security::class)->match('rfi', '#(http|ftp){1,1}(s){0,1}://.*#i', $input, $request);
    }

    public static function scriptUrls(): array
    {
        return [
            ['http://evil.example/shell.php'],
            ['https://evil.example/shell.PHP5'],
            ['ftp://evil.example/shell.phtml'],
            ['https://evil.example/shell.phar'],
            ['https://evil.example/config.inc'],
            ['https://evil.example/shell.php?cmd=id'],
            ['https://evil.example/shell.php#top'],
            ['https://evil.example/shell%2Ephp'],
            ['https://evil.example/shell.php%00'],
            ['https://evil.example/shell.php%00.jpg'],
            ["https://evil.example/shell.php\0"],
        ];
    }

    #[DataProvider('scriptUrls')]
    public function testUrlsOfScriptsAreDetected(string $url)
    {
        $this->assertTrue($this->matchesRfi($url));
        $this->assertTrue($this->matchesRfi(['user' => ['page' => $url]]));
    }

    public static function ordinaryValues(): array
    {
        return [
            ['https://example.com'],
            ['https://example.com/about?ref=index.php'],
            ['https://example.com/photo.jpg'],
            ['https://example.com/php'],
            ['https://safe.example/index.php'],
            ['See https://example.com/index.php for the details'],
            ['app://example.com/?next=https://example.com/index.php'],
        ];
    }

    #[DataProvider('ordinaryValues')]
    public function testOrdinaryValuesAreNotDetected(string $value)
    {
        $this->assertFalse($this->matchesRfi($value));
    }

    public function testSubmittedUrlsAreNeverRequested()
    {
        $server = stream_socket_server('tcp://127.0.0.1:0');
        $address = stream_socket_get_name($server, false);

        $this->assertTrue($this->matchesRfi(["http://{$address}/a.php", "http://{$address}/b.php"]));
        $this->assertFalse($this->matchesRfi(["http://{$address}/latest/meta-data"]));

        $connection = @stream_socket_accept($server, 0);
        fclose($server);

        $this->assertFalse($connection);
    }

    public function testSensitiveInputIsRedactedFromThreats()
    {
        Http::fake();
        Config::set('mission-control.issues.redact', ['sin']);

        $threat = app(Security::class)->recordThreat('xss', [
            'comment' => '<script>',
            'password' => 'hunter2',
            'sin' => '123',
            'user' => ['api_token' => ['abc'], 'name' => 'Sam'],
            'tags' => ['a', 'b'],
        ]);

        $expected = [
            'comment' => '<script>',
            'password' => '[redacted]',
            'sin' => '[redacted]',
            'user' => ['api_token' => '[redacted]', 'name' => 'Sam'],
            'tags' => ['a', 'b'],
        ];

        $this->assertSame($expected, $threat['data']['input']);
        Http::assertSent(fn ($request) => $request['data']['input'] === $expected);
    }
}
