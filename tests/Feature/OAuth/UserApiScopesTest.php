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
}
