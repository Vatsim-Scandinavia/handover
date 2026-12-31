<?php

declare(strict_types=1);

namespace Tests\Feature\Vatsim;

use App\Vatsim\VatsimConnect;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use Illuminate\Support\Facades\Log;
use League\OAuth2\Client\Provider\AbstractProvider;
use ReflectionProperty;
use Tests\TestCase;
use UnexpectedValueException;

class VatsimConnectLoggingTest extends TestCase
{
    public function test_the_configured_client_logs_non_json_responses(): void
    {
        $log = Log::spy();
        $connect = $this->app->make(VatsimConnect::class);

        // Swap only the transport, so the provider's own middleware stays.
        $provider = new ReflectionProperty(VatsimConnect::class, 'provider')->getValue($connect);
        $this->assertInstanceOf(AbstractProvider::class, $provider);
        $client = $provider->getHttpClient();
        $this->assertInstanceOf(Client::class, $client);
        $stack = $client->getConfig('handler');
        $this->assertInstanceOf(HandlerStack::class, $stack);
        $stack->setHandler(new MockHandler([new Response(429, ['Content-Type' => 'text/html'], 'Slow down')]));

        try {
            $connect->exchangeCode('code');
            $this->fail('Expected the OAuth client to reject the response.');
        } catch (UnexpectedValueException) {
            $log->shouldHaveReceived('warning')->once();
        }
    }
}
