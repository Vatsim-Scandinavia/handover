<?php

declare(strict_types=1);

namespace Tests\Feature\OAuth;

use App\Models\Group;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Laravel\Passport\Client;
use Tests\Concerns\RunsOAuthFlows;
use Tests\TestCase;

class OidcUserinfoTest extends TestCase
{
    use RefreshDatabase, RunsOAuthFlows;

    public function test_get_and_post_return_the_same_claims_as_the_id_token(): void
    {
        $user = User::factory()->create(['first_name' => 'Ada', 'last_name' => 'Lovelace']);
        Group::factory()->create()->members()->attach($user->id);
        $tokens = $this->signIn($user, $this->oidcClient(), ['scope' => 'openid profile email groups']);

        $idTokenClaims = Arr::except(
            $this->jwtPayload($tokens['id_token']),
            ['iss', 'aud', 'exp', 'iat', 'auth_time', 'nonce', 'at_hash'],
        );

        $this->assertSame((string) $user->id, $idTokenClaims['sub']);
        $this->assertEquals($idTokenClaims, $this->bearerJson('GET', '/oauth/userinfo', $tokens['access_token'])->assertOk()->json());
        $this->assertEquals($idTokenClaims, $this->bearerJson('POST', '/oauth/userinfo', $tokens['access_token'])->assertOk()->json());
    }

    public function test_it_returns_only_sub_for_the_openid_scope_alone(): void
    {
        $user = User::factory()->create();
        $tokens = $this->signIn($user, $this->oidcClient(), ['scope' => 'openid']);

        $this->bearerJson('GET', '/oauth/userinfo', $tokens['access_token'])->assertOk()->assertExactJson(['sub' => (string) $user->id]);
    }

    public function test_a_token_without_the_openid_scope_is_refused(): void
    {
        $tokens = $this->signIn(User::factory()->create(), $this->oidcClient(), ['scope' => 'profile email']);

        $this->bearerJson('GET', '/oauth/userinfo', $tokens['access_token'])
            ->assertForbidden()
            ->assertHeader('WWW-Authenticate', 'Bearer error="insufficient_scope", scope="openid"');
    }

    public function test_a_request_without_a_token_is_refused(): void
    {
        $this->getJson('/oauth/userinfo')->assertUnauthorized();
    }

    public function test_vatsim_details_releases_the_vatsim_claim(): void
    {
        $user = User::factory()->create([
            'rating' => 3,
            'rating_short' => 'S2',
            'rating_long' => 'Tower Controller',
            'pilot_rating' => '1',
            'pilot_rating_short' => 'PPL',
            'pilot_rating_long' => 'Private Pilot License',
            'region' => 'EMEA',
            'division' => 'EUD',
            'subdivision' => 'SCA',
            'country' => 'NO',
        ]);

        $claims = $this->claimsFor($user, 'openid vatsim_details');

        $this->assertSame([
            'rating' => ['id' => 3, 'short' => 'S2', 'long' => 'Tower Controller'],
            'pilot_rating' => ['id' => 1, 'short' => 'PPL', 'long' => 'Private Pilot License'],
            'region' => ['id' => 'EMEA'],
            'division' => ['id' => 'EUD'],
            'subdivision' => ['id' => 'SCA'],
        ], $claims['vatsim']);
        $this->assertArrayNotHasKey('country', $claims);
    }

    public function test_country_releases_the_country_claim(): void
    {
        $claims = $this->claimsFor(User::factory()->create(['country' => 'NO']), 'openid country');

        $this->assertSame('NO', $claims['country']);
        $this->assertArrayNotHasKey('vatsim', $claims);
    }

    public function test_other_scopes_release_neither_claim(): void
    {
        $claims = $this->claimsFor(User::factory()->create(['country' => 'NO']), 'openid profile email groups full_name');

        $this->assertArrayNotHasKey('vatsim', $claims);
        $this->assertArrayNotHasKey('country', $claims);
    }

    public function test_missing_values_are_left_out(): void
    {
        $user = User::factory()->create([
            'pilot_rating' => '0',
            'pilot_rating_short' => null,
            'pilot_rating_long' => null,
            'region' => 'EMEA',
            'division' => null,
            'subdivision' => null,
            'country' => null,
        ]);

        $claims = $this->claimsFor($user, 'openid vatsim_details country');

        $this->assertSame([
            'rating' => ['id' => 1, 'short' => 'OBS', 'long' => 'Observer'],
            'pilot_rating' => ['id' => 0],
            'region' => ['id' => 'EMEA'],
        ], $claims['vatsim']);
        $this->assertArrayNotHasKey('country', $claims);
    }

    /**
     * Signs the member in and returns the UserInfo claims, after checking that
     * the ID token carries the same vatsim and country claims.
     *
     * @return array<mixed>
     */
    private function claimsFor(User $user, string $scope): array
    {
        $tokens = $this->signIn($user, $this->oidcClient(), ['scope' => $scope]);
        $this->assertIsString($tokens['id_token']);
        $this->assertIsString($tokens['access_token']);

        $idToken = $this->jwtPayload($tokens['id_token']);
        $userinfo = $this->bearerJson('GET', '/oauth/userinfo', $tokens['access_token'])->assertOk()->json();
        $this->assertIsArray($userinfo);

        $names = ['vatsim', 'country'];
        $this->assertSame(Arr::only($idToken, $names), Arr::only($userinfo, $names));

        return $userinfo;
    }

    private function oidcClient(): Client
    {
        return $this->makeClientAllowing(['openid', 'profile', 'email', 'groups', 'full_name', 'vatsim_details', 'country']);
    }
}
