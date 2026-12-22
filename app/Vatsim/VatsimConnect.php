<?php

declare(strict_types=1);

namespace App\Vatsim;

use Exception;
use League\OAuth2\Client\Provider\AbstractProvider;
use League\OAuth2\Client\Provider\Exception\IdentityProviderException;
use League\OAuth2\Client\Token\AccessToken;

/**
 * The app's only way to talk to VATSIM Connect, the OAuth server members
 * log in with. AppServiceProvider configures the provider.
 */
final readonly class VatsimConnect
{
    /**
     * @param  list<string>  $requiredScopes  scopes the member cannot untick
     */
    public function __construct(
        private AbstractProvider $provider,
        private array $requiredScopes,
    ) {}

    /**
     * @return array{url: string, state: string}
     */
    public function authorizationUrl(): array
    {
        $url = $this->provider->getAuthorizationUrl([
            'required_scopes' => implode(' ', $this->requiredScopes),
        ]);

        return ['url' => $url, 'state' => $this->provider->getState()];
    }

    public function exchangeCode(string $code): AccessToken
    {
        /** @var AccessToken */
        return $this->provider->getAccessToken('authorization_code', ['code' => $code]);
    }

    /**
     * @return AccessToken|null null when VATSIM rejects the refresh token
     *
     * @throws Exception when the refresh fails for another reason, such as an outage
     */
    public function refresh(AccessToken $token): ?AccessToken
    {
        try {
            /** @var AccessToken */
            return $this->provider->getAccessToken('refresh_token', ['refresh_token' => $token->getRefreshToken()]);
        } catch (IdentityProviderException $exception) {
            if ($this->rejectsRefreshToken($exception)) {
                return null;
            }

            throw $exception;
        }
    }

    private function rejectsRefreshToken(IdentityProviderException $exception): bool
    {
        // The standard answer, RFC 6749 section 5.2.
        if ($exception->getMessage() === 'invalid_grant') {
            return true;
        }

        // NON-STANDARD: VATSIM Connect answers invalid_request (HTTP 401), as
        // league/oauth2-server did before 9.0. RFC 6749 reserves that code for
        // malformed requests, so only the description tells the two apart.
        $body = $exception->getResponseBody();

        return $exception->getMessage() === 'invalid_request'
            && is_array($body)
            && ($body['error_description'] ?? null) === 'The refresh token is invalid.';
    }

    /**
     * @throws IncompleteConsent when the member withheld a scope we require
     */
    public function member(AccessToken $token): Member
    {
        return Member::fromResourceOwner($this->provider->getResourceOwner($token)->toArray());
    }
}
