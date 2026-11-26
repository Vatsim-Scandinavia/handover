<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Group;
use App\Services\GroupMemberships\AddOutcome;
use App\Services\GroupMemberships\NestOutcome;
use App\Services\GroupMemberships\RemoveOutcome;
use App\Services\GroupMemberships\UnnestOutcome;
use App\User;
use Illuminate\Support\Facades\DB;

/**
 * Every change to who is in a group: members, and groups nested in groups.
 * It keeps the rules that hold whoever makes the change. Who may make it is
 * GroupPolicy's job; reading effective membership is the resolver's.
 */
final readonly class GroupMemberships
{
    public function __construct(
        private GroupMembershipResolver $resolver,
        private GroupManagerService $managers,
    ) {}

    public function add(Group $group, User $member, ?User $addedBy = null): AddOutcome
    {
        if ($group->members()->whereKey($member->id)->exists()) {
            return AddOutcome::AlreadyMember;
        }

        $group->members()->attach($member->id, ['added_by' => $addedBy?->id, 'created_at' => now()]);
        $this->managers->incrementCacheVersion();

        return AddOutcome::Added;
    }

    /** An admin group always keeps one member, so someone can still manage Handover. */
    public function remove(Group $group, User $member): RemoveOutcome
    {
        if (! $group->members()->whereKey($member->id)->exists()) {
            return RemoveOutcome::NotMember;
        }
        if ($group->is_admin_group && $group->members()->count() === 1) {
            return RemoveOutcome::LastAdminGroupMember;
        }

        $group->members()->detach($member->id);
        $this->managers->incrementCacheVersion();

        return RemoveOutcome::Removed;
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
        if ($inserted === 0) {
            return NestOutcome::AlreadyNested;
        }
        $this->managers->incrementCacheVersion();

        return NestOutcome::Nested;
    }

    public function unnest(Group $child, Group $parent): UnnestOutcome
    {
        $deleted = DB::table('group_hierarchy')
            ->where('parent_id', $parent->id)
            ->where('child_id', $child->id)
            ->delete();
        if ($deleted === 0) {
            return UnnestOutcome::NotNested;
        }
        $this->managers->incrementCacheVersion();

        return UnnestOutcome::Unnested;
    }
}
