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
use Illuminate\Support\Collection;

/**
 * Which groups each group manager may manage. Admins may manage every group;
 * who is an admin is Admins' job. One instance lives for one request and
 * remembers its answers, because the policy asks the same questions many
 * times per page.
 */
#[Scoped]
class GroupManagerService
{
    /** @var array<int, array<int, string>> user id => manageable group ids */
    private array $manageable = [];

    public function __construct(
        private readonly GroupMembershipResolver $resolver,
        private readonly Admins $admins,
    ) {}

    public function canManage(User $user, Group $group): bool
    {
        if ($this->admins->isAdmin($user)) {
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
        if (! $this->admins->isAdmin($user)) {
            $query->whereIn('id', $this->manageableGroupIds($user));
        }

        return $query;
    }

    /** @return array<int, string> */
    public function manageableGroupIds(User $user): array
    {
        return $this->manageable[$user->id] ??= $this->resolveManageableGroupIds($user);
    }

    /**
     * Every manager rule that targets the group.
     *
     * @return Collection<int, GroupManagerRuleByGroup|GroupManagerRuleByTag|GroupManagerRuleByAttribute>
     */
    public function rulesTargeting(Group $group): Collection
    {
        $group->loadMissing('tags', 'attributeValues.definition');

        return $this->rules()->filter(fn ($rule): bool => $rule->targets($group));
    }

    /** @return array<int, string> why the user may manage the group, one sentence per rule */
    public function grantingRulesFor(User $user, Group $group): array
    {
        $membership = $this->resolver->effectiveMembership($user);
        $viaGroups = Group::query()->whereIn('id', $membership)->get();

        return $this->rulesTargeting($group)
            ->whereIn('manager_group_id', array_keys($membership))
            ->map(function ($rule) use ($membership, $viaGroups): string {
                $match = match (true) {
                    $rule instanceof GroupManagerRuleByTag => " (via tag \"{$rule->target_tag}\")",
                    $rule instanceof GroupManagerRuleByAttribute => " (via {$rule->target_attribute_key}={$rule->target_attribute_value})",
                    default => '',
                };
                $via = $membership[$rule->manager_group_id];

                return "Member of \"{$rule->managerGroup?->name}\"".$match.($via === null ? '' : " (inherited via \"{$viaGroups->find($via)?->name}\")");
            })
            ->values()
            ->all();
    }

    /** @return array<int, string> */
    private function resolveManageableGroupIds(User $user): array
    {
        // The navigation asks this on every page, and most users are in no group.
        $userGroupIds = $this->resolver->effectiveGroupIds($user);
        if ($userGroupIds === []) {
            return [];
        }

        $rules = $this->rules()->whereIn('manager_group_id', $userGroupIds);
        if ($rules->isEmpty()) {
            return [];
        }

        return Group::with('tags', 'attributeValues.definition')->get()
            ->filter(fn (Group $group): bool => $rules->contains(fn ($rule): bool => $rule->targets($group)))
            ->map(fn (Group $group): string => $group->id)
            ->values()
            ->all();
    }

    /**
     * Rules are matched in PHP: MySQL's collation ignores case and accents.
     *
     * @return Collection<int, GroupManagerRuleByGroup|GroupManagerRuleByTag|GroupManagerRuleByAttribute>
     */
    private function rules(): Collection
    {
        return collect([
            ...GroupManagerRuleByGroup::with('managerGroup')->get(),
            ...GroupManagerRuleByTag::with('managerGroup')->get(),
            ...GroupManagerRuleByAttribute::with('managerGroup')->get(),
        ]);
    }
}
