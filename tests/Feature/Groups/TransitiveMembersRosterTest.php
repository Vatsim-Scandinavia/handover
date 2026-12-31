<?php

declare(strict_types=1);

namespace Tests\Feature\Groups;

use App\Models\Group;
use App\Models\GroupManagerRuleByGroup;
use App\Services\GroupMembershipResolver;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TransitiveMembersRosterTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $admin = User::factory()->create();
        Group::factory()->admin()->create()->members()->attach($admin->id, ['created_at' => now()]);

        return $admin;
    }

    private function nest(Group $child, Group $parent): void
    {
        DB::table('group_hierarchy')->insert(['parent_id' => $parent->id, 'child_id' => $child->id]);
    }

    private function enrol(Group $group, User $user): User
    {
        $group->members()->attach($user->id, ['created_at' => now()]);

        return $user;
    }

    private function transitiveMembers(Group $group): array
    {
        return resolve(GroupMembershipResolver::class)->transitiveMembers($group);
    }

    // ── Resolver traversal ───────────────────────────────────────────────

    public function test_resolver_collects_members_down_a_three_level_chain(): void
    {
        // bottom → middle → top (each nests into the next).
        [$top, $middle, $bottom] = [Group::factory()->create(), Group::factory()->create(), Group::factory()->create()];
        $this->nest($middle, $top);
        $this->nest($bottom, $middle);

        $deep = $this->enrol($bottom, User::factory()->create());
        $mid = $this->enrol($middle, User::factory()->create());

        $map = $this->transitiveMembers($top);

        // Both roll up to the top group, each via the group they enrol in.
        $this->assertSame([$bottom->id], $map[$deep->id]);
        $this->assertSame([$middle->id], $map[$mid->id]);
    }

    public function test_member_reachable_by_two_paths_appears_once(): void
    {
        // Diamond: bottom nests into both left and right, both nest into top.
        [$top, $left, $right, $bottom] = Group::factory()->count(4)->create()->all();
        $this->nest($left, $top);
        $this->nest($right, $top);
        $this->nest($bottom, $left);
        $this->nest($bottom, $right);

        $user = $this->enrol($bottom, User::factory()->create());

        // Enrolled only in bottom → a single source, no duplication from the two paths.
        $this->assertSame([$bottom->id], $this->transitiveMembers($top)[$user->id]);
    }

    public function test_direct_membership_is_recorded_alongside_inherited(): void
    {
        $group = Group::factory()->create();
        $child = Group::factory()->create();
        $this->nest($child, $group);

        $user = User::factory()->create();
        $this->enrol($group, $user); // direct
        $this->enrol($child, $user); // also inherited

        $sources = $this->transitiveMembers($group)[$user->id];
        $this->assertContains($group->id, $sources);
        $this->assertContains($child->id, $sources);
    }

    public function test_counts_each_member_once_per_group(): void
    {
        // Diamond: bottom nests into both left and right, both nest into top.
        [$top, $left, $right, $bottom] = Group::factory()->count(4)->create()->all();
        $this->nest($left, $top);
        $this->nest($right, $top);
        $this->nest($bottom, $left);
        $this->nest($bottom, $right);

        $shared = User::factory()->create();
        $this->enrol($top, $shared);
        $this->enrol($bottom, $shared);
        $this->enrol($left, User::factory()->create());

        $counts = resolve(GroupMembershipResolver::class)
            ->transitiveMemberCounts([$top, $left, $right, $bottom]);

        $this->assertSame([$top->id => 2, $left->id => 2, $right->id => 1, $bottom->id => 1], $counts);
    }

    // ── Page ─────────────────────────────────────────────────────────────

    public function test_members_page_shows_direct_and_inherited_with_source(): void
    {
        $group = Group::factory()->create();
        $child = Group::factory()->create(['name' => 'Norway Trainees']);
        $this->nest($child, $group);

        $ada = $this->enrol($group, User::factory()->create(['first_name' => 'Ada']));
        $bo = $this->enrol($child, User::factory()->create(['first_name' => 'Bo']));

        $this->actingAs($this->admin())
            ->get(route('groups.members.index', $group))
            ->assertOk()
            ->assertSee('Ada')                                          // direct member listed
            ->assertSee('Bo')                                           // inherited member listed
            ->assertSee('<span class="badge bg-success">Direct</span>', false)  // direct source badge
            ->assertSee('via Norway Trainees')                          // inherited source badge
            ->assertSee(route('groups.members.destroy', [$group, $ada]))      // direct members can be removed here
            ->assertDontSee(route('groups.members.destroy', [$group, $bo]));  // inherited ones only in their own group
    }

    public function test_members_page_lists_a_diamond_member_once(): void
    {
        $group = Group::factory()->create();
        $left = Group::factory()->create();
        $right = Group::factory()->create();
        $this->nest($left, $group);
        $this->nest($right, $group);

        $user = User::factory()->create(['first_name' => 'Solo', 'last_name' => 'Once']);
        $this->enrol($left, $user);
        $this->enrol($right, $user);

        $html = $this->actingAs($this->admin())
            ->get(route('groups.members.index', $group))
            ->assertOk()
            ->getContent();

        $this->assertSame(1, substr_count($html, '<td>Solo Once</td>'));
    }

    public function test_members_search_filters_the_roster(): void
    {
        $group = Group::factory()->create();
        $child = Group::factory()->create();
        $this->nest($child, $group);

        $this->enrol($group, User::factory()->create(['first_name' => 'Ada', 'last_name' => 'Lovelace']));
        $this->enrol($child, User::factory()->create(['first_name' => 'Zizzy', 'last_name' => 'Quill']));

        $this->actingAs($this->admin())
            ->get(route('groups.members.index', ['group' => $group, 'search' => 'Ada']))
            ->assertOk()
            ->assertSee('<td>Ada Lovelace</td>', false)
            ->assertDontSee('Zizzy');
    }

    public function test_manager_can_view_members(): void
    {
        $manager = User::factory()->create();
        $managerGroup = Group::factory()->create();
        $group = Group::factory()->create();
        $this->enrol($managerGroup, $manager);
        GroupManagerRuleByGroup::query()->create(['manager_group_id' => $managerGroup->id, 'target_group_id' => $group->id]);

        $this->actingAs($manager)
            ->get(route('groups.members.index', $group))
            ->assertOk();
    }

    public function test_user_without_access_cannot_view_members(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('groups.members.index', Group::factory()->create()))
            ->assertForbidden();
    }

    // MySQL can order equal names differently on each page. SQLite does not.
    public function test_paging_shows_every_member_once_when_names_are_equal(): void
    {
        $group = Group::factory()->create();
        $members = User::factory()->count(120)->create(['first_name' => 'Kari', 'last_name' => 'Nordmann']);
        $group->members()->attach($members->modelKeys(), ['created_at' => now()]);
        $admin = $this->admin();

        $seen = [];
        foreach (range(1, 5) as $page) {
            $this->actingAs($admin)
                ->get(route('groups.members.index', ['group' => $group, 'page' => $page]))
                ->assertViewHas('members', function (LengthAwarePaginator $members) use (&$seen): bool {
                    $seen = [...$seen, ...$members->pluck('id')];

                    return true;
                });
        }

        $this->assertEqualsCanonicalizing($members->modelKeys(), $seen);
    }
}
