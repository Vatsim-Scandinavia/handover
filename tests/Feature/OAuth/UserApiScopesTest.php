<?php

declare(strict_types=1);

namespace Tests\Feature\OAuth;

use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Passport\Passport;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class UserApiScopesTest extends TestCase
{
    use RefreshDatabase;

    #[TestWith(['full_name'])]
    #[TestWith(['profile'])]
    public function test_a_name_scope_releases_the_name_fields_only(string $scope): void
    {
        $user = User::factory()->create(['first_name' => 'Jane', 'last_name' => 'Doe']);
        Passport::actingAs($user, [$scope]);

        $this->getJson('/api/user')->assertOk()
            ->assertJsonPath('data.personal.name_first', 'Jane')
            ->assertJsonPath('data.personal.name_last', 'Doe')
            ->assertJsonPath('data.personal.name_full', 'Jane Doe')
            ->assertJsonPath('data.personal.name_full_cid', "Jane Doe ({$user->id})")
            ->assertJsonPath('data.personal.email', null)
            ->assertJsonPath('data.vatsim.rating.id', null);
    }

    public function test_the_name_fields_are_null_without_a_name_scope(): void
    {
        Passport::actingAs(User::factory()->create(), ['openid', 'email']);

        $this->getJson('/api/user')->assertOk()
            ->assertJsonPath('data.personal.name_first', null)
            ->assertJsonPath('data.personal.name_full_cid', null);
    }

    /**
     * @param  list<string>  $names
     */
    #[TestWith(['country', ['Norway', 'N/A', 'N/A', 'N/A']])]
    #[TestWith(['vatsim_details', ['N/A', 'Europe, Middle East and Africa', 'Europe (except UK)', 'Scandinavia']])]
    #[TestWith(['email', ['N/A', 'N/A', 'N/A', 'N/A']])]
    public function test_a_stored_name_is_released_with_the_scope_of_its_id(string $scope, array $names): void
    {
        $user = User::factory()->create([
            'country_name' => 'Norway',
            'region_name' => 'Europe, Middle East and Africa',
            'division_name' => 'Europe (except UK)',
            'subdivision_name' => 'Scandinavia',
        ]);
        Passport::actingAs($user, [$scope]);

        $this->assertSame($names, $this->placeNames());
    }

    public function test_a_name_that_is_not_stored_reads_as_not_available(): void
    {
        Passport::actingAs(User::factory()->create(), ['country', 'vatsim_details']);

        $this->assertSame(['N/A', 'N/A', 'N/A', 'N/A'], $this->placeNames());
    }

    #[TestWith(['vatsim_details', 1])]
    #[TestWith(['email', null])]
    public function test_the_pilot_rating_id_is_a_number_or_null_without_the_scope(string $scope, ?int $id): void
    {
        Passport::actingAs(User::factory()->create(['pilot_rating' => 1]), [$scope]);

        // assertJsonPath compares strictly, so "1" fails.
        $this->getJson('/api/user')->assertOk()->assertJsonPath('data.vatsim.pilotrating.id', $id);
    }

    /**
     * @return list<mixed> country, region, division and subdivision
     */
    private function placeNames(): array
    {
        $response = $this->getJson('/api/user')->assertOk();

        return [
            $response->json('data.personal.country.name'),
            $response->json('data.vatsim.region.name'),
            $response->json('data.vatsim.division.name'),
            $response->json('data.vatsim.subdivision.name'),
        ];
    }
}
