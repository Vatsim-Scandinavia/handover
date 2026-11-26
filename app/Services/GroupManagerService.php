<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Group;
use App\Models\GroupManagerRuleByAttribute;
use App\Models\GroupManagerRuleByGroup;
use App\Models\GroupManagerRuleByTag;
use App\User;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Facades\DB;

/**
 * Who is an admin and which groups each group manager may manage. One
 * instance lives for one request and remembers its answers, because the
 * policy asks the same questions many times per page.
 */
#[Scoped]
class GroupManagerService
{
    /** @var array<int, bool> user id => is admin */
    private array $admins = [];

    /** @var array<int, list<string>> user id => manageable group ids */
    private array $manageable = [];

    public function __construct(
        private readonly GroupMembershipResolver $resolver = new GroupMembershipResolver
    ) {}

    public function isAdmin(User $user): bool
    {
        return $this->admins[$user->id] ??= $user->groups()->where('is_admin_group', true)->exists();
    }

    public function canManage(User $user, Group $group): bool
    {
        if ($this->isAdmin($user)) {
            return true;
        }

        return in_array($group->id, $this->manageableGroupIds($user), strict: true);
    }

    /**
     * The groups the user may see: every group for an admin, otherwise the
     * ones they manage. The query form of canManage.
     *
     * @return Builder<Group>
     */
    public function visibleGroups(User $user): Builder
    {
        $query = Group::query();
        if (! $this->isAdmin($user)) {
            $query->whereIn('id', $this->manageableGroupIds($user));
        }

        return $query;
    }

    /** @return list<string> */
    public function manageableGroupIds(User $user): array
    {
        return $this->manageable[$user->id] ??= $this->resolveManageableGroupIds($user);
    }

    public function grantingRulesFor(User $user, Group $group): array
    {
        $membership = $this->resolver->effectiveMembership($user);
        $userGroupIds = array_keys($membership);
        if ($userGroupIds === []) {
            return [];
        }

        // Name lookup for the "inherited via X" suffix.
        $viaNames = Group::query()->whereIn('id', array_values(array_filter($membership, fn (?string $v): bool => $v !== null)))
            ->pluck('name', 'id');
        $inheritedSuffix = function (string $managerGroupId) use ($membership, $viaNames): string {
            $viaId = $membership[$managerGroupId] ?? null;

            return $viaId === null ? '' : ' (inherited via "'.($viaNames[$viaId] ?? 'unknown').'")';
        };

        $rules = [];

        // NB: uses a by-reference closure (not `fn (...) =>`), because PHP arrow
        // functions capture outer variables by value — an arrow fn here would push
        // into a local copy of $rules and silently discard it (pre-existing latent
        // bug fixed while wiring in the inherited-via suffix).
        GroupManagerRuleByGroup::query()->whereIn('manager_group_id', $userGroupIds)
            ->where('target_group_id', $group->id)
            ->with('managerGroup')
            ->get()
            ->each(function ($r) use (&$rules, $inheritedSuffix): void {
                $rules[] = "Member of \"{$r->managerGroup->name}\"".$inheritedSuffix($r->manager_group_id);
            });

        $groupTags = $group->tags->pluck('tag')->toArray();
        if (! empty($groupTags)) {
            GroupManagerRuleByTag::query()->whereIn('manager_group_id', $userGroupIds)
                ->whereIn('target_tag', $groupTags)
                ->with('managerGroup')
                ->get()
                ->each(function ($r) use (&$rules, $inheritedSuffix): void {
                    $rules[] = "Member of \"{$r->managerGroup->name}\" (via tag \"{$r->target_tag}\")".$inheritedSuffix($r->manager_group_id);
                });
        }

        $group->loadMissing('attributeValues.definition');
        $groupAttrPairs = $group->attributeValues->mapWithKeys(fn ($av): array => [
            $av->definition->key => $av->value,
        ])->all();

        GroupManagerRuleByAttribute::query()->whereIn('manager_group_id', $userGroupIds)
            ->with('managerGroup')
            ->get()
            ->each(function ($r) use ($groupAttrPairs, &$rules, $inheritedSuffix): void {
                if (($groupAttrPairs[$r->target_attribute_key] ?? null) === $r->target_attribute_value) {
                    $rules[] = "Member of \"{$r->managerGroup->name}\" (via {$r->target_attribute_key}={$r->target_attribute_value})".$inheritedSuffix($r->manager_group_id);
                }
            });

        return $rules;
    }

    /** @return list<string> */
    private function resolveManageableGroupIds(User $user): array
    {
        $userGroupIds = $this->resolver->effectiveGroupIds($user);
        if ($userGroupIds === []) {
            return [];
        }

        $byGroup = GroupManagerRuleByGroup::query()->whereIn('manager_group_id', $userGroupIds)
            ->pluck('target_group_id')
            ->toArray();

        // One join per rule kind: the groups whose tag or attribute a rule names.
        $byTag = DB::table('group_tags')
            ->join('group_manager_rules_by_tag', 'group_manager_rules_by_tag.target_tag', '=', 'group_tags.tag')
            ->whereIn('group_manager_rules_by_tag.manager_group_id', $userGroupIds)
            ->pluck('group_tags.group_id')
            ->toArray();

        $byAttribute = DB::table('group_attribute_values')
            ->join('group_attribute_definitions', 'group_attribute_definitions.id', '=', 'group_attribute_values.attribute_definition_id')
            ->join('group_manager_rules_by_attribute', function (JoinClause $join): void {
                $join->on('group_manager_rules_by_attribute.target_attribute_key', '=', 'group_attribute_definitions.key')
                    ->on('group_manager_rules_by_attribute.target_attribute_value', '=', 'group_attribute_values.value');
            })
            ->whereIn('group_manager_rules_by_attribute.manager_group_id', $userGroupIds)
            ->pluck('group_attribute_values.group_id')
            ->toArray();

        return array_values(array_unique(array_filter(array_merge($byGroup, $byTag, $byAttribute), is_string(...))));
    }
}
