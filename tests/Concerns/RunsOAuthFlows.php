<?php

declare(strict_types=1);

namespace Tests\Concerns;

use App\Models\Passport\ClientPolicy;
use App\User;
use Illuminate\Testing\TestResponse;
use Laravel\Passport\Client;
use Laravel\Passport\ClientRepository;
use Lcobucci\JWT\Encoding\JoseEncoder;
use Lcobucci\JWT\Signer\Key\InMemory;
use Lcobucci\JWT\Signer\Rsa\Sha256;
use Lcobucci\JWT\Token\Parser;
use Lcobucci\JWT\Validation\Constraint\SignedWith;
use Lcobucci\JWT\Validation\Validator;
use phpseclib4\Crypt\PublicKeyLoader;

/**
 * Drives the authorization code and refresh grants the way a relying party does.
 */
trait RunsOAuthFlows
{
    protected string $redirectUri = 'https://client.test/callback';

    /** A PKCE code verifier. */
    protected const CODE_VERIFIER = 'dBjftJeZ4CVP-1J0bZXWFRbN1Tq4Wa2mH2gAuGSo1lE';

    /** Authorize parameters with the S256 code challenge of CODE_VERIFIER. */
    protected const PKCE = ['code_challenge' => 'tz_oa_ckLmqNhjB3bIgMS7oCnabfTkkDP7gluYnTWsU', 'code_challenge_method' => 'S256'];

    protected function makeClient(bool $confidential = true): Client
    {
        return resolve(ClientRepository::class)->createAuthorizationCodeGrantClient(
            'Test Client',
            [$this->redirectUri],
            confidential: $confidential,
        );
    }

    /** @param  list<string>  $scopes  The client policy's allowed scopes. */
    protected function makeClientAllowing(array $scopes): Client
    {
        $client = $this->makeClient();
        $client->policy->update(['allowed_scopes' => $scopes]);

        return $client;
    }

    /** A client that may request every scope. */
    protected function oidcClient(): Client
    {
        return $this->makeClientAllowing(['openid', 'profile', 'email', 'groups', 'full_name', 'vatsim_details', 'country']);
    }

    /** Requests the VATSIM Connect scopes unless $params sets a scope. Pass 'scope' => null to request none. */
    protected function authorizeRequest(User $user, Client $client, array $params = []): TestResponse
    {
        return $this->actingAs($user)->get('/oauth/authorize?'.http_build_query($params + [
            'client_id' => $client->getKey(),
            'redirect_uri' => $this->redirectUri,
            'response_type' => 'code',
            'scope' => implode(' ', ClientPolicy::DEFAULT_SCOPES),
        ]));
    }

    /** Authorize and return the code from the redirect. */
    protected function authorizeCode(User $user, Client $client, array $params = []): string
    {
        $response = $this->authorizeRequest($user, $client, $params);
        $response->assertRedirect();
        $query = $this->redirectQuery($response);
        $this->assertArrayHasKey('code', $query, 'No code in redirect: '.$response->headers->get('Location'));

        return $query['code'];
    }

    protected function redirectQuery(TestResponse $response): array
    {
        parse_str(parse_url($response->headers->get('Location'), PHP_URL_QUERY) ?? '', $query);

        return $query;
    }

    protected function exchangeCode(Client $client, string $code, array $params = []): TestResponse
    {
        return $this->post('/oauth/token', $params + [
            'grant_type' => 'authorization_code',
            'client_id' => $client->getKey(),
            'client_secret' => $client->plainSecret,
            'redirect_uri' => $this->redirectUri,
            'code' => $code,
        ]);
    }

    protected function refresh(Client $client, string $refreshToken, array $params = []): TestResponse
    {
        return $this->post('/oauth/token', $params + [
            'grant_type' => 'refresh_token',
            'client_id' => $client->getKey(),
            'client_secret' => $client->plainSecret,
            'refresh_token' => $refreshToken,
        ]);
    }

    /** Run the whole sign-in and return the token response JSON. */
    protected function signIn(User $user, Client $client, array $params = []): array
    {
        $response = $this->exchangeCode($client, $this->authorizeCode($user, $client, $params));
        $response->assertOk();

        return $response->json();
    }

    /** @return array<string, mixed> */
    protected function jwtPayload(string $jwt): array
    {
        return json_decode(base64_decode(strtr(explode('.', $jwt)[1], '-_', '+/'), true), true);
    }

    /** @return array<string, mixed> */
    protected function jwtHeader(string $jwt): array
    {
        return json_decode(base64_decode(strtr(explode('.', $jwt)[0], '-_', '+/'), true), true);
    }

    /** A JSON request with the access token as a bearer token, and no guard state left from earlier requests. */
    protected function bearerJson(string $method, string $uri, string $accessToken): TestResponse
    {
        $this->app['auth']->forgetGuards();

        return $this->withHeaders(['Authorization' => 'Bearer '.$accessToken])->json($method, $uri);
    }

    /** Check a JWT's RS256 signature the way a relying party does: with the JWKS key its kid names. */
    protected function assertJwtVerifiesAgainstTheJwks(string $jwt): void
    {
        $this->app['auth']->forgetGuards();
        $kid = $this->jwtHeader($jwt)['kid'];
        $jwk = collect($this->getJson('/.well-known/jwks.json')->json('keys'))->firstWhere('kid', $kid);
        $this->assertNotNull($jwk, "The JWKS has no key with kid {$kid}.");

        $publicKey = PublicKeyLoader::load(json_encode($jwk))->toString('PKCS8');
        $token = new Parser(new JoseEncoder)->parse($jwt);

        $this->assertTrue(
            (new Validator)->validate($token, new SignedWith(new Sha256, InMemory::plainText($publicKey))),
            'The JWT signature does not verify against the JWKS.',
        );
    }
}
