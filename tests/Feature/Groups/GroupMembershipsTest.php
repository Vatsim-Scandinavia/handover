<?php

declare(strict_types=1);

namespace Tests\Feature\Groups;

use App\Models\Group;
use App\Services\GroupMembershipResolver;
use App\Services\GroupMemberships;
use App\Services\GroupMemberships\AddOutcome;
use App\Services\GroupMemberships\NestOutcome;
use App\Services\GroupMemberships\RemoveOutcome;
use App\Services\GroupMemberships\UnnestOutcome;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class GroupMembershipsTest extends TestCase
{
    use RefreshDatabase;

    private function memberships(): GroupMemberships
    {
        return resolve(GroupMemberships::class);
    }

    private function resolver(): GroupMembershipResolver
    {
        return resolve(GroupMembershipResolver::class);
    }

    public function test_add_makes_a_member_and_records_who_added_them(): void
    {
        $group = Group::factory()->create();
        $member = User::factory()->create();
        $actor = User::factory()->create();

        $this->assertSame(AddOutcome::Added, $this->memberships()->add($group, $member, addedBy: $actor));
        $this->assertSame($actor->id, DB::table('group_user')->where('group_id', $group->id)->where('user_id', $member->id)->value('added_by'));
    }

    public function test_adding_a_member_twice_changes_nothing(): void
    {
        $group = Group::factory()->create();
        $member = User::factory()->create();
        $this->memberships()->add($group, $member);

        $this->assertSame(AddOutcome::AlreadyMember, $this->memberships()->add($group, $member));
        $this->assertSame(1, $group->members()->count());
    }

    public function test_remove_takes_a_member_out(): void
    {
        $group = Group::factory()->create();
        $member = User::factory()->create();
        $this->memberships()->add($group, $member);

        $this->assertSame(RemoveOutcome::Removed, $this->memberships()->remove($group, $member));
        $this->assertSame(0, $group->members()->count());
    }

    public function test_removing_a_non_member_changes_nothing(): void
    {
        $group = Group::factory()->create();

        $this->assertSame(RemoveOutcome::NotMember, $this->memberships()->remove($group, User::factory()->create()));
    }

    public function test_the_last_admin_cannot_be_removed(): void
    {
        $admins = Group::factory()->admin()->create();
        $first = User::factory()->create();
        $second = User::factory()->create();
        $this->memberships()->add($admins, $first);
        $this->memberships()->add($admins, $second);

        $this->assertSame(RemoveOutcome::Removed, $this->memberships()->remove($admins, $first));
        $this->assertSame(RemoveOutcome::LastAdmin, $this->memberships()->remove($admins, $second));
        $this->assertTrue($admins->members()->whereKey($second->id)->exists());
    }

    public function test_an_admin_group_may_lose_its_last_member_while_another_admin_group_has_one(): void
    {
        $emptied = Group::factory()->admin()->create();
        $other = Group::factory()->admin()->create();
        $leaving = User::factory()->create();
        $this->memberships()->add($emptied, $leaving);
        $this->memberships()->add($other, User::factory()->create());

        $this->assertSame(RemoveOutcome::Removed, $this->memberships()->remove($emptied, $leaving));
        $this->assertSame(0, $emptied->members()->count());
    }

    public function test_an_admin_in_two_admin_groups_stays_an_admin_until_removed_from_both(): void
    {
        $first = Group::factory()->admin()->create();
        $second = Group::factory()->admin()->create();
        $admin = User::factory()->create();
        $this->memberships()->add($first, $admin);
        $this->memberships()->add($second, $admin);

        $this->assertSame(RemoveOutcome::Removed, $this->memberships()->remove($first, $admin));
        $this->assertSame(RemoveOutcome::LastAdmin, $this->memberships()->remove($second, $admin));
    }

    public function test_an_admin_group_member_who_is_only_nested_does_not_count_as_an_admin(): void
    {
        $admins = Group::factory()->admin()->create();
        $nested = Group::factory()->create();
        $this->memberships()->nest($nested, $admins);
        $this->memberships()->add($nested, User::factory()->create());
        $last = User::factory()->create();
        $this->memberships()->add($admins, $last);

        $this->assertSame(RemoveOutcome::LastAdmin, $this->memberships()->remove($admins, $last));
    }

    public function test_nest_makes_a_group_a_member_of_another(): void
    {
        [$child, $parent] = Group::factory()->count(2)->create()->all();

        $this->assertSame(NestOutcome::Nested, $this->memberships()->nest($child, $parent));
        $this->assertSame([$parent->id], $this->resolver()->memberOf($child));
    }

    public function test_nesting_twice_changes_nothing(): void
    {
        [$child, $parent] = Group::factory()->count(2)->create()->all();
        $this->memberships()->nest($child, $parent);

        $this->assertSame(NestOutcome::AlreadyNested, $this->memberships()->nest($child, $parent));
    }

    public function test_a_group_cannot_nest_in_itself(): void
    {
        $group = Group::factory()->create();

        $this->assertSame(NestOutcome::IntoItself, $this->memberships()->nest($group, $group));
        $this->assertSame([], $this->resolver()->memberOf($group));
    }

    public function test_nesting_cannot_close_a_cycle(): void
    {
        [$a, $b, $c] = Group::factory()->count(3)->create()->all();
        $this->memberships()->nest($b, $a);
        $this->memberships()->nest($c, $b);

        $this->assertSame(NestOutcome::WouldCycle, $this->memberships()->nest($a, $b));
        $this->assertSame(NestOutcome::WouldCycle, $this->memberships()->nest($a, $c));
        $this->assertSame([], $this->resolver()->memberOf($a));
    }

    public function test_a_group_may_be_in_two_groups_that_share_a_parent(): void
    {
        [$child, $left, $right, $top] = Group::factory()->count(4)->create()->all();
        $this->memberships()->nest($left, $top);
        $this->memberships()->nest($right, $top);
        $this->memberships()->nest($child, $left);

        $this->assertSame(NestOutcome::Nested, $this->memberships()->nest($child, $right));
    }

    public function test_unnest_takes_a_group_out(): void
    {
        [$child, $parent] = Group::factory()->count(2)->create()->all();
        $this->memberships()->nest($child, $parent);

        $this->assertSame(UnnestOutcome::Unnested, $this->memberships()->unnest($child, $parent));
        $this->assertSame([], $this->resolver()->memberOf($child));
        $this->assertSame(UnnestOutcome::NotNested, $this->memberships()->unnest($child, $parent));
    }
}
