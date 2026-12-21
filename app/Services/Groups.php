<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Group;
use App\Services\Groups\DeleteOutcome;
use App\Services\Groups\GroupData;
use App\Services\Groups\UpdateOutcome;
use App\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Creating, changing and deleting groups. It keeps the rules that hold
 * whoever makes the change. Who may make it is GroupPolicy's job; who is in
 * a group is GroupMemberships'.
 */
final readonly class Groups
{
    public function __construct(private Admins $admins) {}

    public function create(GroupData $data): Group
    {
        return DB::transaction(function () use ($data): Group {
            $group = Group::query()->create($data->columns());
            $this->syncDetails($group, $data);

            return $group;
        });
    }

    /** Demoting an admin group must leave Handover with an admin. Every admin flag change is logged. */
    public function update(Group $group, GroupData $data, User $by): UpdateOutcome
    {
        if (! $data->isAdminGroup && ! $this->admins->remainAfterDemoting($group)) {
            return UpdateOutcome::LastAdmin;
        }

        $wasAdminGroup = $group->is_admin_group;
        DB::transaction(function () use ($group, $data): void {
            $group->update($data->columns());
            $this->syncDetails($group, $data);
        });

        if ($wasAdminGroup !== $data->isAdminGroup) {
            Log::warning('is_admin_group toggled', [
                'group_id' => $group->id,
                'group_slug' => $group->slug,
                'changed_by' => $by->id,
                'old_value' => $wasAdminGroup,
                'new_value' => $data->isAdminGroup,
            ]);
        }

        return UpdateOutcome::Updated;
    }

    /**
     * Only a group nothing depends on may go. The foreign keys block the
     * other cases too; checking first gives a clear outcome.
     */
    public function delete(Group $group): DeleteOutcome
    {
        if ($group->requiringClients()->exists()) {
            return DeleteOutcome::RequiredByClients;
        }
        if ($group->members()->exists()) {
            return DeleteOutcome::HasMembers;
        }

        try {
            $group->delete();
        } catch (QueryException) {
            // A member was added after the check, and the foreign key stopped the delete.
            return DeleteOutcome::HasMembers;
        }

        return DeleteOutcome::Deleted;
    }

    private function syncDetails(Group $group, GroupData $data): void
    {
        $group->tags()->delete();
        foreach ($data->tags as $tag) {
            $group->tags()->create(['tag' => $tag]);
        }

        foreach ($data->attributes as $definitionId => $value) {
            if ($value === null) {
                $group->attributeValues()->where('attribute_definition_id', $definitionId)->delete();
            } else {
                $group->attributeValues()->updateOrCreate(
                    ['attribute_definition_id' => $definitionId],
                    ['value' => $value]
                );
            }
        }
    }
}
