<?php

declare(strict_types=1);

namespace App\Services\Groups;

use Illuminate\Support\Arr;

/** A group's own details, as an admin enters them on the group form. */
final readonly class GroupData
{
    /**
     * @param  list<string>  $tags
     * @param  array<int|string, ?string>  $attributes  attribute definition id => value; null removes it
     */
    public function __construct(
        public string $slug,
        public string $name,
        public ?string $description,
        public bool $isAdminGroup,
        public array $tags,
        public array $attributes,
    ) {}

    /**
     * The values stored on the group row itself. Tags and attributes live in their own tables.
     *
     * @return array{slug: string, name: string, description: ?string, is_admin_group: bool}
     */
    public function columns(): array
    {
        return [
            'slug' => $this->slug,
            'name' => $this->name,
            'description' => $this->description,
            'is_admin_group' => $this->isAdminGroup,
        ];
    }

    /** @param  array<mixed>  $validated  the group form, already validated */
    public static function fromValidated(array $validated): self
    {
        $description = $validated['description'] ?? null;
        $tags = array_filter(Arr::wrap($validated['tags'] ?? []), fn (mixed $tag): bool => is_string($tag) && $tag !== '');
        $attributes = array_map(
            fn (mixed $value): ?string => is_string($value) && $value !== '' ? $value : null,
            Arr::wrap($validated['attributes'] ?? []),
        );

        return new self(
            slug: Arr::string($validated, 'slug'),
            name: Arr::string($validated, 'name'),
            description: is_string($description) ? $description : null,
            isAdminGroup: filter_var($validated['is_admin_group'] ?? false, FILTER_VALIDATE_BOOLEAN),
            tags: array_values(array_unique($tags)),
            attributes: $attributes,
        );
    }
}
