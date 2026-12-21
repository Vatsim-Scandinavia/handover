<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Group;
use App\Services\GroupMemberships\AddOutcome;
use App\Services\GroupMemberships\NestOutcome;
use App\Services\GroupMemberships\RemoveOutcome;
use App\Services\GroupMemberships\UnnestOutcome;
use App\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Every change to who is in a group: members, and groups nested in groups.
 * It keeps the rules that hold whoever makes the change. Who may make it is
 * GroupPolicy's job; reading effective membership is the resolver's.
 */
final readonly class GroupMemberships
{
    public function __construct(private GroupMembershipResolver $resolver) {}

    public function add(Group $group, User $member, ?User $addedBy = null): AddOutcome
    {
        if ($group->members()->whereKey($member->id)->exists()) {
            return AddOutcome::AlreadyMember;
        }

        $group->members()->attach($member->id, ['added_by' => $addedBy?->id, 'created_at' => now()]);

        return AddOutcome::Added;
    }

    /** Handover always keeps at least one admin, so someone can still manage it. */
    public function remove(Group $group, User $member): RemoveOutcome
    {
        if (! $group->members()->whereKey($member->id)->exists()) {
            return RemoveOutcome::NotMember;
        }
        if ($group->is_admin_group && ! $this->adminRemainsWithout($group, $member)) {
            return RemoveOutcome::LastAdmin;
        }

        $group->members()->detach($member->id);

        return RemoveOutcome::Removed;
    }

    /** Whether some direct membership of an admin group is left once $member leaves $group. */
    private function adminRemainsWithout(Group $group, User $member): bool
    {
        return DB::table('group_user')
            ->join('groups', 'groups.id', '=', 'group_user.group_id')
            ->where('groups.is_admin_group', true)
            ->where(fn (Builder $q) => $q->where('group_user.group_id', '!=', $group->id)->orWhere('group_user.user_id', '!=', $member->id))
            ->exists();
    }

    /** Make $child a member of $parent. Nesting stays free of cycles. */
    public function nest(Group $child, Group $parent): NestOutcome
    {
        if ($child->is($parent)) {
            return NestOutcome::IntoItself;
        }
        if (in_array($child->id, $this->resolver->memberOf($parent), true)) {
            return NestOutcome::WouldCycle;
        }

        $inserted = DB::table('group_hierarchy')->insertOrIgnore([
            'parent_id' => $parent->id,
            'child_id' => $child->id,
        ]);

        return $inserted === 0 ? NestOutcome::AlreadyNested : NestOutcome::Nested;
    }

    public function unnest(Group $child, Group $parent): UnnestOutcome
    {
        $deleted = DB::table('group_hierarchy')
            ->where('parent_id', $parent->id)
            ->where('child_id', $child->id)
            ->delete();

        return $deleted === 0 ? UnnestOutcome::NotNested : UnnestOutcome::Unnested;
    }
}
