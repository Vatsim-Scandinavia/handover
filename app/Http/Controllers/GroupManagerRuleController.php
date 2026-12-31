<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Group;
use App\Models\GroupAttributeDefinition;
use App\Models\GroupManagerRuleByAttribute;
use App\Models\GroupManagerRuleByGroup;
use App\Models\GroupManagerRuleByTag;
use App\Services\GroupManagerService;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class GroupManagerRuleController extends Controller
{
    public function __construct(private readonly GroupManagerService $managers) {}

    public function destroyFromOverview(Request $request, string $type, int $rule)
    {
        $this->authorize('manageRules', Group::class);

        $this->findRule($type, $rule)->delete();

        return back()->with('success', 'Rule removed.');
    }

    public function overview(): Factory|View
    {
        $this->authorize('manageRules', Group::class);

        $groupRules = GroupManagerRuleByGroup::with(['managerGroup', 'targetGroup'])->get();
        $tagRules = GroupManagerRuleByTag::with('managerGroup')->get();
        $attrRules = GroupManagerRuleByAttribute::with('managerGroup')->get();

        $rules = collect()
            ->merge($groupRules->map(fn ($r): array => ['manager' => $r->managerGroup, 'type' => 'group',     'rule' => $r]))
            ->merge($tagRules->map(fn ($r): array => ['manager' => $r->managerGroup, 'type' => 'tag',       'rule' => $r]))
            ->merge($attrRules->map(fn ($r): array => ['manager' => $r->managerGroup, 'type' => 'attribute', 'rule' => $r]))
            ->filter(fn ($e): bool => $e['manager'] !== null)
            ->sortBy('manager.name')
            ->values();

        return view('groups.rules-overview', ['rules' => $rules]);
    }

    public function index(Group $group): Factory|View
    {
        $this->authorize('manageRules', Group::class);

        $allGroups = Group::query()->orderBy('name')->get();
        $definitions = GroupAttributeDefinition::query()->orderBy('key')->get();

        $rules = $this->managers->rulesTargeting($group);

        return view('groups.rules', [
            'group' => $group,
            'allGroups' => $allGroups,
            'definitions' => $definitions,
            'groupRules' => $rules->whereInstanceOf(GroupManagerRuleByGroup::class),
            'tagRules' => $rules->whereInstanceOf(GroupManagerRuleByTag::class),
            'attrRules' => $rules->whereInstanceOf(GroupManagerRuleByAttribute::class),
        ]);
    }

    public function store(Request $request, Group $group)
    {
        $this->authorize('manageRules', Group::class);
        $type = $request->validate(['type' => ['required', 'in:group,tag,attribute']])['type'];

        match ($type) {
            'group' => $this->storeGroupRule($request, $group),
            'tag' => $this->storeTagRule($request),
            'attribute' => $this->storeAttributeRule($request),
        };

        return back()->with('success', 'Rule added.');
    }

    public function destroy(Request $request, Group $group, string $type, int $rule)
    {
        $this->authorize('manageRules', Group::class);

        $managerRule = $this->findRule($type, $rule);
        abort_unless($managerRule->targets($group), 404);
        $managerRule->delete();

        return back()->with('success', 'Rule removed.');
    }

    private function findRule(string $type, int $id): GroupManagerRuleByAttribute|GroupManagerRuleByGroup|GroupManagerRuleByTag
    {
        return match ($type) {
            'group' => GroupManagerRuleByGroup::query()->findOrFail($id),
            'tag' => GroupManagerRuleByTag::query()->findOrFail($id),
            'attribute' => GroupManagerRuleByAttribute::query()->findOrFail($id),
            default => abort(404),
        };
    }

    private function storeGroupRule(Request $request, Group $group): void
    {
        $data = $request->validate([
            'manager_group_id' => ['required', 'uuid', 'exists:groups,id'],
        ]);
        GroupManagerRuleByGroup::query()->firstOrCreate([
            'manager_group_id' => $data['manager_group_id'],
            'target_group_id' => $group->id,
        ]);
    }

    private function storeTagRule(Request $request): void
    {
        $data = $request->validate([
            'manager_group_id' => ['required', 'uuid', 'exists:groups,id'],
            'target_tag' => ['required', 'regex:/^[a-z0-9-]+$/', 'max:32'],
        ]);
        GroupManagerRuleByTag::query()->firstOrCreate([
            'manager_group_id' => $data['manager_group_id'],
            'target_tag' => $data['target_tag'],
        ]);
    }

    private function storeAttributeRule(Request $request): void
    {
        $data = $request->validate([
            'manager_group_id' => ['required', 'uuid', 'exists:groups,id'],
            'target_attribute_key' => ['required', 'exists:group_attribute_definitions,key'],
            'target_attribute_value' => ['required', 'string', 'max:255'],
        ]);
        GroupManagerRuleByAttribute::query()->firstOrCreate([
            'manager_group_id' => $data['manager_group_id'],
            'target_attribute_key' => $data['target_attribute_key'],
            'target_attribute_value' => $data['target_attribute_value'],
        ]);
    }
}
