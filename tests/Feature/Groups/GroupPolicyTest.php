<?php

declare(strict_types=1);

namespace Tests\Feature\Groups;

use App\Models\Group;
use App\Models\GroupManagerRuleByGroup;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class GroupPolicyTest extends TestCase
{
    use RefreshDatabase;

    private const array ABILITIES = ['view', 'update', 'delete', 'addMember', 'removeMember', 'nest'];

    private const array ABILITIES_WITHOUT_GROUP = ['viewAny', 'create', 'manageRules', 'manageAttributes'];

    /** @var array<string, User> */
    private array $users = [];

    /** @var array<string, Group> */
    private array $groups = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->groups['adminGroup'] = Group::factory()->admin()->create();
        $this->groups['group'] = Group::factory()->create();
        $managers = Group::factory()->create();

        foreach (['admin', 'manager', 'outsider'] as $role) {
            $this->users[$role] = User::factory()->create();
        }
        $this->groups['adminGroup']->members()->attach($this->users['admin']->id, ['created_at' => now()]);
        $managers->members()->attach($this->users['manager']->id, ['created_at' => now()]);

        foreach ([$this->groups['group'], $this->groups['adminGroup']] as $target) {
            GroupManagerRuleByGroup::query()->create(['manager_group_id' => $managers->id, 'target_group_id' => $target->id]);
        }
    }

    /** @return array<string, array{string, string, array<string, bool>}> */
    public static function matrix(): array
    {
        $none = array_fill_keys([...self::ABILITIES, ...self::ABILITIES_WITHOUT_GROUP], false);
        $all = array_fill_keys([...self::ABILITIES, ...self::ABILITIES_WITHOUT_GROUP], true);
        $manager = ['viewAny' => true, 'view' => true, 'addMember' => true, 'removeMember' => true] + $none;

        return [
            'admin on a group' => ['admin', 'group', $all],
            'admin on an admin group' => ['admin', 'adminGroup', $all],
            'manager on a group' => ['manager', 'group', $manager],
            'manager on an admin group' => ['manager', 'adminGroup', ['addMember' => false, 'removeMember' => false] + $manager],
            'outsider on a group' => ['outsider', 'group', $none],
        ];
    }

    /** @param array<string, bool> $expected */
    #[DataProvider('matrix')]
    public function test_who_may_do_what(string $role, string $target, array $expected): void
    {
        $user = $this->users[$role];
        $group = $this->groups[$target];

        $actual = [];
        foreach (self::ABILITIES as $ability) {
            $actual[$ability] = $user->can($ability, $group);
        }
        foreach (self::ABILITIES_WITHOUT_GROUP as $ability) {
            $actual[$ability] = $user->can($ability, Group::class);
        }

        ksort($actual);
        ksort($expected);
        $this->assertSame($expected, $actual);
    }

    public function test_membership_through_a_nested_group_does_not_make_an_admin(): void
    {
        $nested = Group::factory()->create();
        $nested->parents()->attach($this->groups['adminGroup']->id);
        $user = User::factory()->create();
        $nested->members()->attach($user->id, ['created_at' => now()]);

        $this->assertFalse($user->can('update', $this->groups['group']));
    }

    public function test_a_manager_may_not_add_members_to_an_admin_group_over_http(): void
    {
        $member = User::factory()->create();

        $this->actingAs($this->users['manager'])
            ->post(route('groups.members.store', $this->groups['adminGroup']), ['cid' => $member->id])
            ->assertForbidden();
        $this->assertFalse($this->groups['adminGroup']->members()->whereKey($member->id)->exists());
    }

    public function test_a_manager_may_not_remove_members_of_an_admin_group_over_http(): void
    {
        $admin = $this->users['admin'];

        $this->actingAs($this->users['manager'])
            ->delete(route('groups.members.destroy', [$this->groups['adminGroup'], $admin]))
            ->assertForbidden();
        $this->assertTrue($this->groups['adminGroup']->members()->whereKey($admin->id)->exists());
    }
}
