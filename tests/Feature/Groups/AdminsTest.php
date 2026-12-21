<?php

declare(strict_types=1);

namespace Tests\Feature\Groups;

use App\Models\Group;
use App\Services\Admins;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminsTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_direct_member_of_an_admin_group_is_an_admin(): void
    {
        $admin = User::factory()->create();
        Group::factory()->admin()->create()->members()->attach($admin->id, ['created_at' => now()]);

        $this->assertTrue((new Admins)->isAdmin($admin));
    }

    public function test_a_user_in_no_admin_group_is_not_an_admin(): void
    {
        $user = User::factory()->create();
        Group::factory()->create()->members()->attach($user->id, ['created_at' => now()]);

        $this->assertFalse((new Admins)->isAdmin($user));
    }

    public function test_nesting_under_an_admin_group_does_not_make_an_admin(): void
    {
        $user = User::factory()->create();
        $childGroup = Group::factory()->create();
        $adminGroup = Group::factory()->admin()->create();
        DB::table('group_hierarchy')->insert(['parent_id' => $adminGroup->id, 'child_id' => $childGroup->id]);
        $childGroup->members()->attach($user->id, ['created_at' => now()]);

        $this->assertFalse((new Admins)->isAdmin($user));
    }
}
