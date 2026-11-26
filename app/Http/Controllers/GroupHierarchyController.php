<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Group;
use App\Services\GroupMemberships;
use App\Services\GroupMemberships\NestOutcome;
use App\Services\GroupMemberships\UnnestOutcome;
use App\Support\EditMode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class GroupHierarchyController extends Controller
{
    public function __construct(private readonly GroupMemberships $memberships) {}

    // Make {group} a member of another group.
    public function store(Request $request, Group $group): RedirectResponse
    {
        $this->authorize('nest', $group);
        $request->validate(['parent_id' => ['required', 'uuid', 'exists:groups,id']]);
        $parent = Group::query()->findOrFail($request->string('parent_id')->toString());

        return EditMode::keep($this->nested($group, $parent, 'parent_id'));
    }

    // Take {group} out of a group it is a member of.
    public function destroy(Group $group, Group $parent): RedirectResponse
    {
        $this->authorize('nest', $group);
        $parent = Group::query()->findOrFail($parent);

        $outcome = $this->memberships->unnest($group, $parent);

        return EditMode::keep(match ($outcome) {
            UnnestOutcome::Unnested => back()->with('success', "Removed {$group->name} from {$parent->name}."),
            UnnestOutcome::NotNested => back()->with('info', "{$group->name} is not a member of {$parent->name}. No action taken."),
        });
    }

    // Add another group as a member of {group}.
    public function storeChild(Request $request, Group $group): RedirectResponse
    {
        $this->authorize('nest', $group);
        $request->validate(['child_id' => ['required', 'uuid', 'exists:groups,id']]);
        $child = Group::query()->findOrFail($request->string('child_id')->toString());

        $outcome = $this->memberships->nest($child, $group);

        // Member groups live on the members page, which has no edit mode to keep.
        return $this->nested($child, $group, 'child_id');
    }

    // Take a member group out of {group}.
    public function destroyChild(Group $group, Group $child): RedirectResponse
    {
        $this->authorize('nest', $group);

        return $this->unnested($child, $group);
    }

    // Nest $child in $parent and say how it went. Errors go to $field.
    private function nested(Group $child, Group $parent, string $field): RedirectResponse
    {
        return match ($this->memberships->nest($child, $parent)) {
            NestOutcome::IntoItself => back()->withErrors([$field => "{$child->name} cannot be a member of itself."]),
            NestOutcome::WouldCycle => back()->withErrors([$field => "{$parent->name} is already a member of {$child->name}, directly or through other groups."]),
            NestOutcome::Nested, NestOutcome::AlreadyNested => back()->with('success', "Added {$child->name} to {$parent->name}."),
        };
    }

    private function unnested(Group $child, Group $parent): RedirectResponse
    {
        return match ($this->memberships->unnest($child, $parent)) {
            UnnestOutcome::Unnested => back()->with('success', "Removed {$child->name} from {$parent->name}."),
            UnnestOutcome::NotNested => back()->with('info', "{$child->name} is not a member of {$parent->name}. No action taken."),
        };
    }
}
