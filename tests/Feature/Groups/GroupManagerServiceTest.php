<?php

declare(strict_types=1);

namespace Tests\Feature\Groups;

use App\Models\Group;
use App\Models\GroupAttributeDefinition;
use App\Models\GroupAttributeValue;
use App\Models\GroupManagerRuleByAttribute;
use App\Models\GroupManagerRuleByGroup;
use App\Models\GroupManagerRuleByTag;
use App\Models\GroupTag;
use App\Services\Admins;
use App\Services\GroupManagerService;
use App\Services\GroupMembershipResolver;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class GroupManagerServiceTest extends TestCase
{
    use RefreshDatabase;

    private GroupManagerService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new GroupManagerService(new GroupMembershipResolver, new Admins);
    }

    public function test_can_manage_via_specific_group_rule(): void
    {
        $manager = User::factory()->create();
        $managerGroup = Group::factory()->create();
        $targetGroup = Group::factory()->create();
        $managerGroup->members()->attach($manager->id, ['created_at' => now()]);
        GroupManagerRuleByGroup::query()->create([
            'manager_group_id' => $managerGroup->id,
            'target_group_id' => $targetGroup->id,
        ]);

        $this->assertTrue($this->service->canManage($manager, $targetGroup));
    }

    public function test_can_manage_via_tag_rule(): void
    {
        $manager = User::factory()->create();
        $managerGroup = Group::factory()->create();
        $targetGroup = Group::factory()->create();
        $managerGroup->members()->attach($manager->id, ['created_at' => now()]);
        GroupTag::query()->create(['group_id' => $targetGroup->id, 'tag' => 'vacc']);
        GroupManagerRuleByTag::query()->create([
            'manager_group_id' => $managerGroup->id,
            'target_tag' => 'vacc',
        ]);

        $this->assertTrue($this->service->canManage($manager, $targetGroup));
    }

    public function test_can_manage_via_attribute_rule(): void
    {
        $manager = User::factory()->create();
        $managerGroup = Group::factory()->create();
        $targetGroup = Group::factory()->create();
        $def = GroupAttributeDefinition::factory()->create(['key' => 'region']);
        $managerGroup->members()->attach($manager->id, ['created_at' => now()]);
        GroupAttributeValue::query()->create([
            'group_id' => $targetGroup->id,
            'attribute_definition_id' => $def->id,
            'value' => 'EUR',
        ]);
        GroupManagerRuleByAttribute::query()->create([
            'manager_group_id' => $managerGroup->id,
            'target_attribute_key' => 'region',
            'target_attribute_value' => 'EUR',
        ]);

        $this->assertTrue($this->service->canManage($manager, $targetGroup));
    }

    public function test_tags_and_attribute_values_match_exactly(): void
    {
        $manager = User::factory()->create();
        $managerGroup = Group::factory()->create();
        $managerGroup->members()->attach($manager->id, ['created_at' => now()]);
        $def = GroupAttributeDefinition::factory()->create(['key' => 'city']);
        GroupManagerRuleByTag::query()->create(['manager_group_id' => $managerGroup->id, 'target_tag' => 'vacc']);
        GroupManagerRuleByAttribute::query()->create([
            'manager_group_id' => $managerGroup->id,
            'target_attribute_key' => 'city',
            'target_attribute_value' => 'Malmö',
        ]);
        $group = function (string $tag, string $city) use ($def): Group {
            $group = Group::factory()->create();
            $group->tags()->create(['tag' => $tag]);
            $group->attributeValues()->create(['attribute_definition_id' => $def->id, 'value' => $city]);

            return $group;
        };
        $byTag = $group('vacc', 'Oslo');
        $byAttribute = $group('other', 'Malmö');
        $otherCase = $group('VACC', 'malmö');
        $otherAccent = $group('vácc', 'Malmo');

        $this->assertEqualsCanonicalizing([$byTag->id, $byAttribute->id], $this->service->manageableGroupIds($manager));
        $this->assertCount(1, $this->service->grantingRulesFor($manager, $byTag));
        $this->assertCount(1, $this->service->grantingRulesFor($manager, $byAttribute));
        $this->assertSame([], $this->service->grantingRulesFor($manager, $otherCase));
        $this->assertSame([], $this->service->grantingRulesFor($manager, $otherAccent));
    }

    public function test_cannot_manage_without_matching_rule(): void
    {
        $manager = User::factory()->create();
        $managerGroup = Group::factory()->create();
        $targetGroup = Group::factory()->create();
        $managerGroup->members()->attach($manager->id, ['created_at' => now()]);
        // no rules created

        $this->assertFalse($this->service->canManage($manager, $targetGroup));
    }

    public function test_admin_can_manage_any_group(): void
    {
        $admin = User::factory()->create();
        $adminGroup = Group::factory()->admin()->create();
        $adminGroup->members()->attach($admin->id, ['created_at' => now()]);
        $targetGroup = Group::factory()->create();

        $this->assertTrue($this->service->canManage($admin, $targetGroup));
    }

    public function test_inherited_membership_grants_management_rights(): void
    {
        $user = User::factory()->create();
        $childGroup = Group::factory()->create();
        $managerGroup = Group::factory()->create(); // parent of childGroup
        $targetGroup = Group::factory()->create();

        DB::table('group_hierarchy')->insert([
            'parent_id' => $managerGroup->id,
            'child_id' => $childGroup->id,
        ]);
        $childGroup->members()->attach($user->id, ['created_at' => now()]);
        GroupManagerRuleByGroup::query()->create([
            'manager_group_id' => $managerGroup->id, // rule attached to the PARENT
            'target_group_id' => $targetGroup->id,
        ]);

        // User is only a direct member of the child, but inherits managerGroup.
        $this->assertTrue($this->service->canManage($user, $targetGroup));
    }

    public function test_granting_rules_note_inherited_path(): void
    {
        $user = User::factory()->create();
        $childGroup = Group::factory()->create(['name' => 'vACC Norway']);
        $managerGroup = Group::factory()->create(['name' => 'vACC Directors']);
        $targetGroup = Group::factory()->create();

        DB::table('group_hierarchy')->insert([
            'parent_id' => $managerGroup->id,
            'child_id' => $childGroup->id,
        ]);
        $childGroup->members()->attach($user->id, ['created_at' => now()]);
        GroupManagerRuleByGroup::query()->create([
            'manager_group_id' => $managerGroup->id,
            'target_group_id' => $targetGroup->id,
        ]);

        $rules = $this->service->grantingRulesFor($user, $targetGroup);
        $this->assertStringContainsString('vACC Directors', $rules[0]);
        $this->assertStringContainsString('inherited via "vACC Norway"', $rules[0]);
    }

    public function test_rule_target_does_not_expand_to_nested_children(): void
    {
        // A by-group rule targets a parent group. Nesting must NOT extend the rule's
        // target set to the parent's children — only the MANAGER side expands.
        $manager = User::factory()->create();
        $managerGroup = Group::factory()->create();
        $parent = Group::factory()->create();
        $child = Group::factory()->create();
        $managerGroup->members()->attach($manager->id, ['created_at' => now()]);
        DB::table('group_hierarchy')->insert(['parent_id' => $parent->id, 'child_id' => $child->id]);
        GroupManagerRuleByGroup::query()->create([
            'manager_group_id' => $managerGroup->id,
            'target_group_id' => $parent->id,
        ]);

        $this->assertTrue($this->service->canManage($manager, $parent));  // the target itself
        $this->assertFalse($this->service->canManage($manager, $child));  // NOT its nested child
    }
}
