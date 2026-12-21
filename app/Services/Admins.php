<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Group;
use App\User;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Who is an admin, and whether a change would leave Handover without one.
 * An admin is a direct member of an admin group. Nesting never makes anyone
 * an admin. Handover always keeps at least one admin.
 *
 * This class only decides. Callers make the change. Two admins who remove
 * each other at the same moment can both pass the check. We accept that:
 * `php artisan groups:add-admin` restores access.
 *
 * One instance lives for one request and remembers isAdmin, because the
 * policy asks it many times per page.
 */
#[Scoped]
final class Admins
{
    /** @var array<int, bool> user id => is admin */
    private array $admins = [];

    public function isAdmin(User $user): bool
    {
        return $this->admins[$user->id] ??= $this->adminMemberships()->where('group_user.user_id', $user->id)->exists();
    }

    /** Whether an admin remains once $member leaves $group. */
    public function remainAfterRemoving(Group $group, User $member): bool
    {
        if (! $group->is_admin_group) {
            return true;
        }

        return $this->adminMemberships()
            ->where(fn (Builder $q) => $q->where('group_user.group_id', '!=', $group->id)->orWhere('group_user.user_id', '!=', $member->id))
            ->exists();
    }

    /** Whether an admin remains once $group stops being an admin group. */
    public function remainAfterDemoting(Group $group): bool
    {
        if (! $group->is_admin_group) {
            return true;
        }

        return $this->adminMemberships()->where('group_user.group_id', '!=', $group->id)->exists();
    }

    /** Every direct membership of an admin group. */
    private function adminMemberships(): Builder
    {
        return DB::table('group_user')
            ->join('groups', 'groups.id', '=', 'group_user.group_id')
            ->where('groups.is_admin_group', true);
    }
}
