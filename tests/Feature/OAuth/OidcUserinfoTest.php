<?php

declare(strict_types=1);

namespace Tests\Feature\OAuth;

use App\Models\Group;
use App\Models\GroupAttributeDefinition;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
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
        $get = $this->bearerJson('GET', '/oauth/userinfo', $tokens['access_token'])->assertOk()->json();
        $this->assertIsArray($get);
        $this->assertEquals($idTokenClaims, Arr::except($get, 'group_details'));
        $this->assertSame($get, $this->bearerJson('POST', '/oauth/userinfo', $tokens['access_token'])->assertOk()->json());
    }

    public function test_userinfo_adds_group_details_while_groups_stays_a_list_of_ids(): void
    {
        $user = User::factory()->create();
        $child = Group::factory()->create(['slug' => 'norway', 'name' => 'Norway']);
        $parent = Group::factory()->create(['slug' => 'europe', 'name' => 'Europe']);
        $parent->children()->attach($child->id);
        $child->members()->attach($user->id);
        $definition = GroupAttributeDefinition::factory()->create(['key' => 'region']);
        foreach ([$child, $parent] as $group) {
            $group->tags()->create(['tag' => "{$group->slug}-tag"]);
            $group->attributeValues()->create(['attribute_definition_id' => $definition->id, 'value' => "{$group->slug}-value"]);
        }
        $tokens = $this->signIn($user, $this->oidcClient(), ['scope' => 'openid groups']);
        $this->assertIsString($tokens['id_token']);
        $this->assertIsString($tokens['access_token']);

        $userinfo = $this->bearerJson('GET', '/oauth/userinfo', $tokens['access_token'])->assertOk()->assertJsonPath('group_details', [
            ['id' => $parent->id, 'slug' => 'europe', 'name' => 'Europe', 'direct' => false, 'tags' => ['europe-tag'], 'attributes' => ['region' => 'europe-value']],
            ['id' => $child->id, 'slug' => 'norway', 'name' => 'Norway', 'direct' => true, 'tags' => ['norway-tag'], 'attributes' => ['region' => 'norway-value']],
        ]);
        $this->assertEqualsCanonicalizing([$child->id, $parent->id], $userinfo->json('groups'));
        foreach ([$tokens['id_token'], $tokens['access_token']] as $token) {
            $claims = $this->jwtPayload($token);
            $this->assertEqualsCanonicalizing([$child->id, $parent->id], $claims['groups']);
            $this->assertArrayNotHasKey('group_details', $claims);
        }
    }

    public function test_a_member_of_no_group_gets_empty_group_claims(): void
    {
        $claims = $this->claimsFor(User::factory()->create(), 'openid groups');

        $this->assertSame([], $claims['groups']);
        $this->assertSame([], $claims['group_details']);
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
            'region_name' => 'Europe, Middle East and Africa',
            'division' => 'EUD',
            'division_name' => 'Europe (except UK)',
            'subdivision' => 'SCA',
            'subdivision_name' => 'Scandinavia',
            'country' => 'NO',
        ]);

        $claims = $this->claimsFor($user, 'openid vatsim_details');

        $this->assertSame([
            'rating' => ['id' => 3, 'short' => 'S2', 'long' => 'Tower Controller'],
            'pilot_rating' => ['id' => 1, 'short' => 'PPL', 'long' => 'Private Pilot License'],
            'region' => ['id' => 'EMEA', 'name' => 'Europe, Middle East and Africa'],
            'division' => ['id' => 'EUD', 'name' => 'Europe (except UK)'],
            'subdivision' => ['id' => 'SCA', 'name' => 'Scandinavia'],
        ], $claims['vatsim']);
        $this->assertArrayNotHasKey('country', $claims);
    }

    public function test_a_name_without_an_id_is_left_out(): void
    {
        $user = User::factory()->create(['subdivision' => null, 'subdivision_name' => 'Scandinavia']);

        $vatsim = $this->claimsFor($user, 'openid vatsim_details')['vatsim'];

        $this->assertIsArray($vatsim);
        $this->assertArrayNotHasKey('subdivision', $vatsim);
    }

    public function test_country_releases_the_country_claim(): void
    {
        $claims = $this->claimsFor(User::factory()->create(['country' => 'NO']), 'openid country');

        $this->assertSame('NO', $claims['country']);
        $this->assertArrayNotHasKey('vatsim', $claims);
    }

    public function test_the_other_scopes_release_no_vatsim_country_or_group_claims(): void
    {
        $user = User::factory()->create(['country' => 'NO']);
        Group::factory()->create()->members()->attach($user->id);

        $claims = $this->claimsFor($user, 'openid profile email full_name');

        $this->assertSame([], Arr::only($claims, ['vatsim', 'country', 'groups', 'group_details']));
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
}
