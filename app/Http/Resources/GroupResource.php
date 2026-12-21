<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Group;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Collection;

class GroupResource extends JsonResource
{
    public function __construct($resource, private readonly bool $direct = true)
    {
        parent::__construct($resource);
    }

    /**
     * The groups of an effective membership, sorted by name.
     *
     * @param  array<string, ?string>  $membership  From GroupMembershipResolver::effectiveMembership.
     * @return Collection<int, self>
     */
    public static function forMembership(array $membership): Collection
    {
        if ($membership === []) {
            return new Collection;
        }

        return Group::query()->whereIn('id', array_keys($membership))
            ->with('tags', 'attributeValues.definition')
            ->orderBy('name')
            ->get()
            ->map(fn (Group $g): self => new self($g, direct: $membership[$g->id] === null))
            ->values();
    }

    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'name' => $this->name,
            'direct' => $this->direct,
            'tags' => $this->tags->pluck('tag')->values()->toArray(),
            'attributes' => $this->attributeValues
                ->mapWithKeys(fn ($av): array => [$av->definition->key => $av->value])
                ->toArray(),
        ];
    }
}
