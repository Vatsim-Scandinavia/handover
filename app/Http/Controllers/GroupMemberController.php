<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Group;
use App\Services\GroupManagerService;
use App\Services\GroupMembershipResolver;
use App\Services\GroupMemberships;
use App\Services\GroupMemberships\AddOutcome;
use App\Services\GroupMemberships\RemoveOutcome;
use App\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class GroupMemberController extends Controller
{
    public function __construct(
        private readonly GroupManagerService $service,
        private readonly GroupMembershipResolver $resolver,
        private readonly GroupMemberships $memberships,
    ) {}

    /**
     * Everyone who counts as a member: enrolled in the group, or in a member
     * group (their members roll up here), with where each membership comes
     * from. Also the group's member groups.
     */
    public function index(Request $request, Group $group, #[CurrentUser] User $user): Factory|View
    {
        $this->authorize('view', $group);

        // userId => enrolment source group ids (this group and/or descendants).
        $sourceMap = $this->resolver->transitiveMembers($group);

        $search = $request->string('search')->toString();
        $query = User::query()->whereIn('id', array_keys($sourceMap))->matching($search)->orderBy('first_name');

        $members = $query->paginate(25)->withQueryString();

        // Names for the descendant groups a membership rolls up through.
        $viaIds = collect($sourceMap)->flatten()->unique()
            ->reject(fn ($id): bool => $id === $group->id)->values();
        $viaNames = Group::query()->whereIn('id', $viaIds)->pluck('name', 'id');

        // userId => ['direct' => bool, 'via' => list<string names>]
        $memberSources = collect($sourceMap)->map(fn ($sources): array => [
            'direct' => in_array($group->id, $sources, true),
            'via' => collect($sources)
                ->reject(fn ($id): bool => $id === $group->id)
                ->map(fn ($id) => $viaNames[$id] ?? 'unknown')
                ->values()->all(),
        ])->all();

        $group->load('children');
        $memberGroupOptions = $isAdmin ? $group->nestingOptions($group->children) : [];

        return view('groups.members', ['group' => $group, 'members' => $members, 'search' => $search, 'memberSources' => $memberSources, 'memberGroupOptions' => $memberGroupOptions]);
    }

    /**
     * Up to ten users matching a name or CID, for the add-member picker.
     * Direct members are disabled, so the picker shows them as added.
     */
    public function candidates(Request $request, Group $group): JsonResponse
    {
        $this->authorize('addMember', $group);

        $term = $request->string('q')->trim()->toString();
        if (mb_strlen($term) < 2) {
            return response()->json([]);
        }

        $users = User::matching($term)->orderBy('first_name')->orderBy('last_name')
            ->limit(10)->get(['id', 'first_name', 'last_name']);
        $memberIds = $group->members()->whereKey($users->modelKeys())->pluck('users.id')->all();

        return response()->json($users->map(fn (User $user): array => [
            'id' => $user->id,
            'name' => trim($user->first_name.' '.$user->last_name),
            'detail' => (string) $user->id,
            'disabled' => in_array($user->id, $memberIds, true),
        ])->values());
    }

    public function store(Request $request, Group $group, #[CurrentUser] User $actor): RedirectResponse
    {
        $this->authorize('addMember', $group);

        $request->validate(['cid' => ['required', 'integer']]);

        $cid = $request->integer('cid');
        $user = User::query()->find($cid);
        if (! $user instanceof User) {
            abort(404, "No user found with CID {$cid}.");
        }
        $name = $user->full_name;

        return match ($this->memberships->add($group, $user, addedBy: $actor)) {
            AddOutcome::Added => back()->with('success', "{$name} added."),
            AddOutcome::AlreadyMember => back()->with('info', "{$name} is already a member. No action taken."),
        };
    }

    public function destroy(Group $group, User $user): RedirectResponse
    {
        $this->authorize('removeMember', $group);
        $name = $user->full_name;

        return match ($this->memberships->remove($group, $user)) {
            RemoveOutcome::Removed => back()->with('success', "{$name} removed."),
            RemoveOutcome::NotMember => back()->with('info', "{$name} is not a member. No action taken."),
            RemoveOutcome::LastAdminGroupMember => back()->withErrors(['member' => 'Cannot remove the last member of an admin group.']),
        };
    }
}
