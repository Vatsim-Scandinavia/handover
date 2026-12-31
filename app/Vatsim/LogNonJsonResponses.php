<?php

declare(strict_types=1);

namespace App\Vatsim;

use Closure;
use GuzzleHttp\Promise\PromiseInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Log\LoggerInterface;

/**
 * Guzzle middleware. The OAuth client drops the HTTP status when VATSIM Connect
 * answers with something other than JSON, so log it here.
 */
final readonly class LogNonJsonResponses
{
    // An allowlist: other headers, such as Set-Cookie and Location, can carry secrets.
    private const array HEADERS = [
        'content_type' => 'Content-Type',
        'retry_after' => 'Retry-After',
        'x_ratelimit_limit' => 'X-RateLimit-Limit',
        'x_ratelimit_remaining' => 'X-RateLimit-Remaining',
        'x_ratelimit_reset' => 'X-RateLimit-Reset',
        'server' => 'Server',
        'cf_ray' => 'CF-Ray',
    ];

    public function __construct(private LoggerInterface $logger) {}

    /**
     * @param  callable(RequestInterface, array<mixed>): PromiseInterface  $handler
     * @return Closure(RequestInterface, array<mixed>): PromiseInterface
     */
    public function __invoke(callable $handler): Closure
    {
        return fn (RequestInterface $request, array $options): PromiseInterface => $handler($request, $options)->then(
            function (ResponseInterface $response) use ($request): ResponseInterface {
                $this->inspect($request, $response);

                return $response;
            },
        );
    }

    private function inspect(RequestInterface $request, ResponseInterface $response): void
    {
        $body = (string) $response->getBody();
        // The OAuth client reads the body after us.
        $response->getBody()->rewind();

        if (is_array(json_decode($body, true))) {
            return;
        }

        $context = [
            'method' => $request->getMethod(),
            'status' => $response->getStatusCode(),
            'bytes' => strlen($body),
        ];

        foreach (self::HEADERS as $key => $header) {
            if ($response->hasHeader($header)) {
                $context[$key] = $response->getHeaderLine($header);
            }
        }

        $this->logger->warning('VATSIM Connect sent a response that is not JSON.', $context);
    }
}
