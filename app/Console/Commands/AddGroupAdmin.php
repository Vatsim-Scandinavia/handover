<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Group;
use App\Services\GroupMemberships;
use App\Services\GroupMemberships\AddOutcome;
use App\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Description('Add a user to the System Administrators group, creating it if necessary')]
#[Signature('groups:add-admin {cid : VATSIM CID to add as system admin}')]
class AddGroupAdmin extends Command
{
    public function handle(GroupMemberships $memberships): int
    {
        $cid = (int) $this->argument('cid');
        $user = User::query()->find($cid);

        if (! $user) {
            $this->error("No user found with CID {$cid}.");

            return self::FAILURE;
        }

        $existing = Group::query()->where('slug', 'system-administrators')->first();

        if ($existing && ! $existing->is_admin_group) {
            $this->error("A group with slug 'system-administrators' already exists but is not an admin group. Resolve this manually.");

            return self::FAILURE;
        }

        $group = $existing ?? Group::query()->create([
            'slug' => 'system-administrators',
            'name' => 'System Administrators',
            'is_admin_group' => true,
        ]);

        $who = "{$user->full_name} (CID: {$cid})";
        $where = "'{$group->name}' (UUID: {$group->id}, slug: {$group->slug})";
        $this->info(match ($memberships->add($group, $user)) {
            AddOutcome::Added => "Added {$who} to {$where}.",
            AddOutcome::AlreadyMember => "{$who} is already a member of {$where}.",
        });

        return self::SUCCESS;
    }
}
