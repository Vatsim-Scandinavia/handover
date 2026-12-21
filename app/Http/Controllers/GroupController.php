<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Group;
use App\Models\GroupAttributeDefinition;
use App\Services\GroupManagerService;
use App\Services\GroupMembershipResolver;
use App\Services\Groups;
use App\Services\Groups\DeleteOutcome;
use App\Services\Groups\GroupData;
use App\Services\Groups\UpdateOutcome;
use App\Support\EditMode;
use App\Support\GroupSearch\GroupQuery;
use App\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class GroupController extends Controller
{
    public function __construct(
        private readonly GroupManagerService $service,
        private readonly GroupMembershipResolver $resolver,
        private readonly Groups $groups,
    ) {}

    /**
     * The overview lists every group the user may see, without pagination, so
     * results can be split into sections by an attribute. Handover holds tens
     * of groups, not thousands.
     */
    public function index(Request $request, #[CurrentUser] User $user): Factory|View
    {
        $visible = $this->service->visibleGroups($user);
        $total = (clone $visible)->count();

        $q = $request->query('q');
        $query = GroupQuery::parse(is_string($q) ? $q : '');
        $sort = $request->query('sort') === 'members' ? 'members' : 'name';
        $groups = $query->apply($visible)
            ->with('tags', 'attributeValues.definition')
            ->orderBy('name')
            ->get();

        // Counts include everyone in member groups, so they come from the resolver, not SQL.
        $counts = $this->resolver->transitiveMemberCounts($groups);
        foreach ($groups as $g) {
            $g->setAttribute('members_count', $counts[$g->id]);
        }
        if ($sort === 'members') {
            // Stable sort: ties stay in name order.
            $groups = $groups->sortByDesc('members_count')->values();
        }

        $definitions = GroupAttributeDefinition::query()->orderBy('key')->get();
        $groupBy = $definitions->firstWhere('key', $request->query('group'));
        $sections = $this->sections($groups, $groupBy);
        $suggestions = $query->suggestions($groups);

        return view('groups.index', ['groups' => $groups, 'total' => $total, 'query' => $query, 'sort' => $sort, 'definitions' => $definitions, 'groupBy' => $groupBy, 'sections' => $sections, 'suggestions' => $suggestions]);
    }

    /**
     * Groups in sections by an attribute value, with groups that lack the
     * attribute last. Without an attribute, one section holds them all.
     *
     * @param  Collection<int, Group>  $groups
     * @return Collection<string, Collection<int, Group>>
     */
    private function sections(Collection $groups, ?GroupAttributeDefinition $by): Collection
    {
        if (! $by instanceof GroupAttributeDefinition) {
            return collect(['' => $groups]);
        }

        return $groups->groupBy(fn (Group $g): string => $g->attributeValue($by->key) ?? '')
            ->sortKeysUsing(fn ($a, $b): int => [$a === '', $a] <=> [$b === '', $b]);
    }

    public function create(): Factory|View
    {
        $this->authorize('create', Group::class);
        $definitions = GroupAttributeDefinition::query()->orderBy('key')->get();

        return view('groups.create', ['definitions' => $definitions]);
    }

    public function store(Request $request)
    {
        $this->authorize('create', Group::class);
        $group = $this->groups->create($this->validateGroup($request));

        return to_route('groups.show', $group)->with('success', 'Group created.');
    }

    public function show(Request $request, Group $group, #[CurrentUser] User $user): Factory|View
    {
        $this->authorize('view', $group);
        $group->load('tags', 'attributeValues.definition', 'parents');
        $group->setAttribute('members_count', count($this->resolver->transitiveMembers($group)));
        // Admins need no reason; a group manager sees the rules that grant access.
        $grantingRules = $user->can('update', $group) ? [] : $this->service->grantingRulesFor($user, $group);
        $editing = EditMode::isOn($request);

        // Groups this one is a member of through its direct parents, each
        // with the direct parents it comes through.
        $through = $this->resolver->indirectMemberOf($group);
        $indirectMemberOf = Group::query()->whereIn('id', array_keys($through))->orderBy('name')->get()
            ->map(fn (Group $g): array => [
                'group' => $g,
                'through' => $group->parents->whereIn('id', $through[$g->id])->pluck('name')->sort()->values()->all(),
            ])->all();

        $definitions = $user->can('update', $group) ? GroupAttributeDefinition::query()->orderBy('key')->get() : collect();
        $memberOfOptions = $user->can('nest', $group) ? $group->nestingOptions($group->parents) : [];

        return view('groups.show', ['group' => $group, 'grantingRules' => $grantingRules, 'editing' => $editing, 'definitions' => $definitions, 'indirectMemberOf' => $indirectMemberOf, 'memberOfOptions' => $memberOfOptions]);
    }

    public function update(Request $request, Group $group, #[CurrentUser] User $user)
    {
        $this->authorize('update', $group);

        return match ($this->groups->update($group, $this->validateGroup($request, $group->id), $user)) {
            UpdateOutcome::Updated => EditMode::keep(to_route('groups.show', $group)->with('success', 'Group updated.')),
            UpdateOutcome::LastAdmin => back()->withErrors(['is_admin_group' => 'Cannot demote: no other admin group has members, so Handover would have no admins.']),
        };
    }

    public function destroy(Group $group)
    {
        $this->authorize('delete', $group);

        return match ($this->groups->delete($group)) {
            DeleteOutcome::Deleted => to_route('groups.index')->with('success', 'Group deleted.'),
            DeleteOutcome::RequiredByClients => back()->withErrors(['group' => 'Cannot delete: '.$this->requiringClientsPhrase($group).' this group.']),
            DeleteOutcome::HasMembers => back()->withErrors(['group' => 'Cannot delete: group still has members.']),
        };
    }

    private function requiringClientsPhrase(Group $group): string
    {
        $clients = $group->requiringClients()->orderBy('name')->pluck('name');

        return $clients->count() === 1
            ? 'the OAuth client '.$clients->first().' requires'
            : 'the OAuth clients '.$clients->join(', ', ' and ').' require';
    }

    private function validateGroup(Request $request, ?string $groupId = null): GroupData
    {
        $reserved = ['create', 'attributes', 'me', 'search', 'admin', 'edit', 'rules'];
        $slugRule = $groupId
            ? Rule::unique('groups', 'slug')->ignore($groupId, 'id')
            : Rule::unique('groups', 'slug');

        // The validator, unlike $request->validate(), is typed to return the validated array.
        $validated = Validator::make($request->all(), [
            'slug' => ['required', 'regex:/^[a-z0-9-]+$/', 'max:64', $slugRule, Rule::notIn($reserved)],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_admin_group' => ['nullable', 'boolean'],
            'tags' => ['nullable', 'array'],
            'tags.*' => ['string', 'regex:/^[a-z0-9-]+$/', 'max:32'],
            'attributes' => ['nullable', 'array'],
            'attributes.*' => ['nullable', 'string', 'max:255'],
        ])->validate();

        return GroupData::fromValidated($validated);
    }
}
