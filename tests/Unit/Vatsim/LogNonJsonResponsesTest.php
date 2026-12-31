<?php

declare(strict_types=1);

namespace Tests\Unit\Vatsim;

use App\Vatsim\LogNonJsonResponses;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\ClientException;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Log\AbstractLogger;
use Stringable;
use Throwable;

class LogNonJsonResponsesTest extends TestCase
{
    /** @var list<array{level: mixed, context: array<mixed>}> */
    private array $logged = [];

    private function client(Response|Throwable $answer): Client
    {
        $logger = new class($this->logged) extends AbstractLogger
        {
            /**
             * @param  list<array{level: mixed, context: array<mixed>}>  $logged
             */
            public function __construct(private array &$logged) {}

            /**
             * @param  array<mixed>  $context
             */
            public function log($level, string|Stringable $message, array $context = []): void
            {
                $this->logged[] = ['level' => $level, 'context' => $context];
            }
        };

        $stack = HandlerStack::create(new MockHandler([$answer]));
        $stack->push(new LogNonJsonResponses($logger));

        return new Client(['handler' => $stack]);
    }

    public function test_a_non_json_response_logs_only_the_allowed_fields_and_stays_readable(): void
    {
        $body = '<h1>Too Many Requests</h1> marker-secret';
        $client = $this->client(new Response(429, [
            'Content-Type' => 'text/html',
            'Retry-After' => '60',
            'X-RateLimit-Limit' => '100',
            'X-RateLimit-Remaining' => '0',
            'X-RateLimit-Reset' => '1700000000',
            'Server' => 'cloudflare',
            'CF-Ray' => 'abc123-OSL',
            'Set-Cookie' => 'session=cookie-secret',
            'Location' => 'https://vatsim.test/?code=location-secret',
        ], $body));

        try {
            $client->post('https://vatsim.test/oauth/token?query=query-secret', [
                'form_params' => ['client_secret' => 'form-secret', 'refresh_token' => 'refresh-secret'],
            ]);
            $this->fail('Expected the 429 to throw.');
        } catch (ClientException $exception) {
            $this->assertSame($body, $exception->getResponse()->getBody()->getContents());
        }

        $this->assertSame([[
            'level' => 'warning',
            'context' => [
                'method' => 'POST',
                'status' => 429,
                'bytes' => strlen($body),
                'content_type' => 'text/html',
                'retry_after' => '60',
                'x_ratelimit_limit' => '100',
                'x_ratelimit_remaining' => '0',
                'x_ratelimit_reset' => '1700000000',
                'server' => 'cloudflare',
                'cf_ray' => 'abc123-OSL',
            ],
        ]], $this->logged);
    }

    public function test_absent_headers_are_left_out(): void
    {
        $this->client(new Response(200, [], 'OK'))->get('https://vatsim.test/api/user');

        $this->assertSame(
            [['level' => 'warning', 'context' => ['method' => 'GET', 'status' => 200, 'bytes' => 2]]],
            $this->logged,
        );
    }

    #[DataProvider('jsonResponses')]
    public function test_a_json_response_logs_nothing(int $status, string $body): void
    {
        $response = $this->client(new Response($status, ['Content-Type' => 'application/json'], $body))
            ->get('https://vatsim.test/api/user', ['http_errors' => false]);

        $this->assertSame($body, $response->getBody()->getContents());
        $this->assertSame([], $this->logged);
    }

    /**
     * @return array<string, array{int, string}>
     */
    public static function jsonResponses(): array
    {
        return [
            'success' => [200, '{"data":{}}'],
            'error' => [401, '{"error":"invalid_request"}'],
        ];
    }

    public function test_a_connection_failure_passes_through_and_logs_nothing(): void
    {
        $failure = new ConnectException('Connection refused', new Request('GET', 'https://vatsim.test/api/user'));

        try {
            $this->client($failure)->get('https://vatsim.test/api/user');
            $this->fail('Expected the connection failure to throw.');
        } catch (ConnectException $exception) {
            $this->assertSame($failure, $exception);
        }

        $this->assertSame([], $this->logged);
    }
}
