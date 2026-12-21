<?php

declare(strict_types=1);

namespace App\Models\Passport;

use App\Models\Group;
use App\OAuth\Origin;
use App\Services\GroupMembershipResolver;
use App\User;
use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\WithoutIncrementing;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Support\Arr;

/**
 * The rules Handover enforces for one client beyond OAuth itself.
 * Every client has exactly one. See CONTEXT.md and ADR 0002.
 *
 * @property string $client_id
 * @property list<string> $allowed_scopes
 * @property bool $implicit_default_scopes Whether a request with no scopes gets the default scopes. Only clients that existed before ADR 0004 have it.
 * @property list<string> $allowed_origins The origins a public client may call the token and userinfo endpoints from, as Origin::of() forms them.
 * @property list<string> $post_logout_redirect_uris The URIs Handover may send the member back to after logout. See CONTEXT.md.
 * @property bool $single_session
 */
#[Fillable(['client_id', 'allowed_scopes', 'implicit_default_scopes', 'allowed_origins', 'post_logout_redirect_uris', 'single_session'])]
#[Table(name: 'oauth_client_policies', key: 'client_id', keyType: 'string')]
#[WithoutIncrementing]
class ClientPolicy extends Model
{
    /**
     * The scopes a client with implicit_default_scopes gets when it requests
     * none, limited to its allowed scopes. Clients created outside the admin
     * UI may request these by name.
     */
    public const DEFAULT_SCOPES = ['full_name', 'email', 'vatsim_details', 'country'];

    protected $attributes = ['single_session' => true, 'implicit_default_scopes' => false];

    protected function casts(): array
    {
        return [
            'allowed_scopes' => 'array',
            'implicit_default_scopes' => 'boolean',
            'allowed_origins' => 'array',
            'post_logout_redirect_uris' => 'array',
            'single_session' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Client, $this>
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class, 'client_id');
    }

    /**
     * The groups whose members may sign in. None means every member may.
     *
     * @return BelongsToMany<Group, $this, Pivot>
     */
    public function requiredGroups(): BelongsToMany
    {
        return $this->belongsToMany(Group::class, 'oauth_client_required_groups', 'client_id', 'group_id');
    }

    /** Whether a public client may call the token and userinfo endpoints from the origin. */
    public function allowsOrigin(string $origin): bool
    {
        return in_array($origin, $this->allowed_origins, true);
    }

    /** Whether Handover may send the member to the URI after logout. The URI must match exactly. */
    public function allowsPostLogoutRedirectUri(string $uri): bool
    {
        return in_array($uri, $this->post_logout_redirect_uris, true);
    }

    /** Whether some active client allows the origin. */
    public static function anyAllowsOrigin(string $origin): bool
    {
        return static::query()
            ->whereJsonContains('allowed_origins', $origin)
            ->whereHas('client', fn (Builder $client) => $client->where('revoked', false))
            ->exists();
    }

    /**
     * Save the fields the admin UI sent. Fields left out keep their value.
     *
     * @param  array{allowed_scopes?: list<string>, allowed_origins?: list<string>, post_logout_redirect_uris?: list<string>, single_session?: bool, required_groups?: list<string>}  $fields
     */
    public function updateFromAdmin(array $fields): void
    {
        $this->fill(Arr::only($fields, ['allowed_scopes', 'post_logout_redirect_uris', 'single_session']));

        if (array_key_exists('allowed_origins', $fields)) {
            $this->allowed_origins = array_values(array_unique(array_map(Origin::of(...), $fields['allowed_origins'])));
        }

        $this->save();

        if (array_key_exists('required_groups', $fields)) {
            $this->requiredGroups()->sync($fields['required_groups']);
        }

        // Pick up the column defaults and the synced groups.
        $this->refresh();
    }

    /**
     * The fields the admin UI shows.
     *
     * @return array{allowed_scopes: list<string>, implicit_default_scopes: bool, allowed_origins: list<string>, post_logout_redirect_uris: list<string>, single_session: bool, required_groups: list<string>}
     */
    public function toAdminArray(): array
    {
        return [
            'allowed_scopes' => $this->allowed_scopes,
            'implicit_default_scopes' => $this->implicit_default_scopes,
            'allowed_origins' => $this->allowed_origins,
            'post_logout_redirect_uris' => $this->post_logout_redirect_uris,
            'single_session' => $this->single_session,
            'required_groups' => $this->requiredGroups->pluck('id')->sort()->values()->all(),
        ];
    }

    /**
     * Whether the user may sign in to the client: the client requires no
     * group, or the user's effective membership includes one it requires.
     */
    public function admits(User $user, GroupMembershipResolver $groups): bool
    {
        $required = $this->requiredGroups()->pluck('groups.id')->all();

        return $required === []
            || array_intersect($required, $groups->effectiveGroupIds($user)) !== [];
    }
}
