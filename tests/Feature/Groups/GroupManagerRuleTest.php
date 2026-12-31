<?php

declare(strict_types=1);

namespace Tests\Feature\Groups;

use App\Models\Group;
use App\Models\GroupAttributeDefinition;
use App\Models\GroupManagerRuleByAttribute;
use App\Models\GroupManagerRuleByGroup;
use App\Models\GroupManagerRuleByTag;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class GroupManagerRuleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function adminUser(): User
    {
        $user = User::factory()->create();
        Group::factory()->admin()->create()->members()->attach($user->id, ['created_at' => now()]);

        return $user;
    }

    public function test_non_admin_cannot_access_rules_page(): void
    {
        $manager = User::factory()->create();
        $mg = Group::factory()->create();
        $tg = Group::factory()->create();
        $mg->members()->attach($manager->id, ['created_at' => now()]);
        GroupManagerRuleByGroup::query()->create(['manager_group_id' => $mg->id, 'target_group_id' => $tg->id]);

        $this->actingAs($manager)->get(route('groups.rules.index', $tg))->assertForbidden();
    }

    public function test_admin_can_view_rules_page(): void
    {
        $group = Group::factory()->create();
        $this->actingAs($this->adminUser())
            ->get(route('groups.rules.index', $group))->assertOk();
    }

    public function test_rules_page_lists_only_the_rules_that_target_the_group(): void
    {
        $target = Group::factory()->create();
        $target->tags()->create(['tag' => 'vacc']);
        $def = GroupAttributeDefinition::factory()->create(['key' => 'city']);
        $target->attributeValues()->create(['attribute_definition_id' => $def->id, 'value' => 'Malmö']);
        $manager = ['manager_group_id' => Group::factory()->create()->id];

        $byGroup = GroupManagerRuleByGroup::query()->create([...$manager, 'target_group_id' => $target->id]);
        $byTag = GroupManagerRuleByTag::query()->create([...$manager, 'target_tag' => 'vacc']);
        $byAttribute = GroupManagerRuleByAttribute::query()->create([...$manager, 'target_attribute_key' => 'city', 'target_attribute_value' => 'Malmö']);

        $other = ['manager_group_id' => Group::factory()->create()->id];
        GroupManagerRuleByGroup::query()->create([...$other, 'target_group_id' => Group::factory()->create()->id]);
        GroupManagerRuleByTag::query()->create([...$other, 'target_tag' => 'VACC']);
        GroupManagerRuleByAttribute::query()->create([...$other, 'target_attribute_key' => 'city', 'target_attribute_value' => 'Malmo']);

        $this->actingAs($this->adminUser())
            ->get(route('groups.rules.index', $target))
            ->assertOk()
            ->assertViewHas('groupRules', fn (Collection $rules): bool => $rules->pluck('id')->all() === [$byGroup->id])
            ->assertViewHas('tagRules', fn (Collection $rules): bool => $rules->pluck('id')->all() === [$byTag->id])
            ->assertViewHas('attrRules', fn (Collection $rules): bool => $rules->pluck('id')->all() === [$byAttribute->id]);
    }

    public function test_can_add_group_type_rule(): void
    {
        $managerGroup = Group::factory()->create();
        $targetGroup = Group::factory()->create();

        $this->actingAs($this->adminUser())
            ->post(route('groups.rules.store', $targetGroup), [
                'type' => 'group',
                'manager_group_id' => $managerGroup->id,
                'target_group_id' => $managerGroup->id,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('group_manager_rules_by_group', [
            'manager_group_id' => $managerGroup->id,
            'target_group_id' => $targetGroup->id,
        ]);
    }

    public function test_can_add_tag_type_rule(): void
    {
        $managerGroup = Group::factory()->create();
        $targetGroup = Group::factory()->create();

        $this->actingAs($this->adminUser())
            ->post(route('groups.rules.store', $targetGroup), [
                'type' => 'tag',
                'manager_group_id' => $managerGroup->id,
                'target_tag' => 'vacc',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('group_manager_rules_by_tag', [
            'manager_group_id' => $managerGroup->id,
            'target_tag' => 'vacc',
        ]);
    }

    public function test_can_add_attribute_type_rule(): void
    {
        $managerGroup = Group::factory()->create();
        $targetGroup = Group::factory()->create();
        GroupAttributeDefinition::factory()->create(['key' => 'region']);

        $this->actingAs($this->adminUser())
            ->post(route('groups.rules.store', $targetGroup), [
                'type' => 'attribute',
                'manager_group_id' => $managerGroup->id,
                'target_attribute_key' => 'region',
                'target_attribute_value' => 'EUR',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('group_manager_rules_by_attribute', [
            'manager_group_id' => $managerGroup->id,
            'target_attribute_key' => 'region',
            'target_attribute_value' => 'EUR',
        ]);
    }

    public function test_can_delete_group_type_rule(): void
    {
        $rule = GroupManagerRuleByGroup::query()->create([
            'manager_group_id' => Group::factory()->create()->id,
            'target_group_id' => Group::factory()->create()->id,
        ]);
        $target = Group::query()->find($rule->target_group_id);

        $this->actingAs($this->adminUser())
            ->delete(route('groups.rules.destroy', [$target, 'group', $rule->id]))
            ->assertRedirect();

        $this->assertDatabaseMissing('group_manager_rules_by_group', ['id' => $rule->id]);
    }

    public function test_can_delete_tag_type_rule(): void
    {
        $managerGroup = Group::factory()->create();
        $targetGroup = Group::factory()->create();
        $targetGroup->tags()->create(['tag' => 'vacc']);
        $rule = GroupManagerRuleByTag::query()->create([
            'manager_group_id' => $managerGroup->id,
            'target_tag' => 'vacc',
        ]);

        $this->actingAs($this->adminUser())
            ->delete(route('groups.rules.destroy', [$targetGroup, 'tag', $rule->id]))
            ->assertRedirect();

        $this->assertDatabaseMissing('group_manager_rules_by_tag', ['id' => $rule->id]);
    }

    public function test_can_delete_attribute_type_rule(): void
    {
        $managerGroup = Group::factory()->create();
        $targetGroup = Group::factory()->create();
        $def = GroupAttributeDefinition::factory()->create(['key' => 'region']);
        $targetGroup->attributeValues()->create(['attribute_definition_id' => $def->id, 'value' => 'EUR']);
        $rule = GroupManagerRuleByAttribute::query()->create([
            'manager_group_id' => $managerGroup->id,
            'target_attribute_key' => 'region',
            'target_attribute_value' => 'EUR',
        ]);

        $this->actingAs($this->adminUser())
            ->delete(route('groups.rules.destroy', [$targetGroup, 'attribute', $rule->id]))
            ->assertRedirect();

        $this->assertDatabaseMissing('group_manager_rules_by_attribute', ['id' => $rule->id]);
    }

    public function test_overview_can_delete_group_type_rule(): void
    {
        $rule = GroupManagerRuleByGroup::query()->create([
            'manager_group_id' => Group::factory()->create()->id,
            'target_group_id' => Group::factory()->create()->id,
        ]);

        $this->actingAs($this->adminUser())
            ->delete(route('groups.rules.overview.destroy', ['group', $rule->id]))
            ->assertRedirect();

        $this->assertDatabaseMissing('group_manager_rules_by_group', ['id' => $rule->id]);
    }

    public function test_overview_can_delete_tag_type_rule(): void
    {
        $rule = GroupManagerRuleByTag::query()->create([
            'manager_group_id' => Group::factory()->create()->id,
            'target_tag' => 'vacc',
        ]);

        $this->actingAs($this->adminUser())
            ->delete(route('groups.rules.overview.destroy', ['tag', $rule->id]))
            ->assertRedirect();

        $this->assertDatabaseMissing('group_manager_rules_by_tag', ['id' => $rule->id]);
    }

    public function test_overview_can_delete_attribute_type_rule(): void
    {
        GroupAttributeDefinition::factory()->create(['key' => 'region']);
        $rule = GroupManagerRuleByAttribute::query()->create([
            'manager_group_id' => Group::factory()->create()->id,
            'target_attribute_key' => 'region',
            'target_attribute_value' => 'EUR',
        ]);

        $this->actingAs($this->adminUser())
            ->delete(route('groups.rules.overview.destroy', ['attribute', $rule->id]))
            ->assertRedirect();

        $this->assertDatabaseMissing('group_manager_rules_by_attribute', ['id' => $rule->id]);
    }

    public function test_overview_non_admin_cannot_delete_rule(): void
    {
        $manager = User::factory()->create();
        $mg = Group::factory()->create();
        $tg = Group::factory()->create();
        $mg->members()->attach($manager->id, ['created_at' => now()]);
        $rule = GroupManagerRuleByGroup::query()->create(['manager_group_id' => $mg->id, 'target_group_id' => $tg->id]);

        $this->actingAs($manager)
            ->delete(route('groups.rules.overview.destroy', ['group', $rule->id]))->assertForbidden();

        $this->assertDatabaseHas('group_manager_rules_by_group', ['id' => $rule->id]);
    }

    public function test_cannot_delete_tag_rule_for_unrelated_group(): void
    {
        $managerGroup = Group::factory()->create();
        $targetGroup = Group::factory()->create();
        $targetGroup->tags()->create(['tag' => 'vacc']);
        $rule = GroupManagerRuleByTag::query()->create([
            'manager_group_id' => $managerGroup->id,
            'target_tag' => 'unrelated-tag',
        ]);

        $this->actingAs($this->adminUser())
            ->delete(route('groups.rules.destroy', [$targetGroup, 'tag', $rule->id]))->assertNotFound();

        $this->assertDatabaseHas('group_manager_rules_by_tag', ['id' => $rule->id]);
    }

    public function test_admin_can_view_overview_page(): void
    {
        $this->actingAs($this->adminUser())
            ->get(route('groups.rules.overview'))->assertOk();
    }

    public function test_non_admin_group_manager_cannot_view_overview_page(): void
    {
        $manager = User::factory()->create();
        $mg = Group::factory()->create();
        $tg = Group::factory()->create();
        $mg->members()->attach($manager->id, ['created_at' => now()]);
        GroupManagerRuleByGroup::query()->create(['manager_group_id' => $mg->id, 'target_group_id' => $tg->id]);

        $this->actingAs($manager)
            ->get(route('groups.rules.overview'))->assertForbidden();
    }

    public function test_overview_omits_rules_with_deleted_manager_group(): void
    {
        $managerGroup = Group::factory()->create();
        $targetGroup = Group::factory()->create();
        GroupManagerRuleByGroup::query()->create([
            'manager_group_id' => $managerGroup->id,
            'target_group_id' => $targetGroup->id,
        ]);

        DB::table('groups')->where('id', $managerGroup->id)->delete();

        $this->actingAs($this->adminUser())
            ->get(route('groups.rules.overview'))->assertOk();
    }
}
