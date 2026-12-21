<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Group;
use App\Services\Admins;
use App\Services\GroupManagerService;
use App\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Who may do what in group management. Admins may do everything. A group
 * manager may view the groups a manager rule targets and change their
 * members, except an admin group's.
 */
class GroupPolicy
{
    use HandlesAuthorization;

    public function __construct(
        private readonly Admins $admins,
        private readonly GroupManagerService $managers,
    ) {}

    /** Whether the user may use group management at all. */
    public function viewAny(User $user): bool
    {
        return $this->admins->isAdmin($user) || $this->managers->manageableGroupIds($user) !== [];
    }

    /** Whether the user may see a group, its members and why they manage it. */
    public function view(User $user, Group $group): bool
    {
        return $this->managers->canManage($user, $group);
    }

    public function create(User $user): bool
    {
        return $this->admins->isAdmin($user);
    }

    public function update(User $user, Group $group): bool
    {
        return $this->admins->isAdmin($user);
    }

    public function delete(User $user, Group $group): bool
    {
        return $this->admins->isAdmin($user);
    }

    public function addMember(User $user, Group $group): bool
    {
        return $this->mayChangeMembers($user, $group);
    }

    public function removeMember(User $user, Group $group): bool
    {
        return $this->mayChangeMembers($user, $group);
    }

    /** Whether the user may nest the group in another or nest others in it. */
    public function nest(User $user, Group $group): bool
    {
        return $this->admins->isAdmin($user);
    }

    public function manageRules(User $user): bool
    {
        return $this->admins->isAdmin($user);
    }

    public function manageAttributes(User $user): bool
    {
        return $this->admins->isAdmin($user);
    }

    /** Only admins change an admin group's members, so a group manager can't grant or revoke admin. */
    private function mayChangeMembers(User $user, Group $group): bool
    {
        if ($group->is_admin_group) {
            return $this->admins->isAdmin($user);
        }

        return $this->managers->canManage($user, $group);
    }
}
