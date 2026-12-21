<?php

declare(strict_types=1);

namespace App\OAuth\Oidc;

use App\Http\Resources\GroupResource;
use App\Services\GroupMembershipResolver;
use App\User;
use Illuminate\Support\Arr;

/**
 * The OpenID Connect claims a member's granted scopes release. The id_token
 * and userinfo carry the same claims, but only userinfo adds group_details, so
 * tokens stay small. See docs/integrations/oidc.md.
 */
class UserClaims
{
    /** Every claim this class can release, in the order discovery lists them. */
    public const SUPPORTED = ['name', 'given_name', 'family_name', 'email', 'vatsim', 'country', 'groups', 'group_details'];

    public function __construct(private readonly GroupMembershipResolver $memberships) {}

    /**
     * The claims for the granted scopes, except sub. Claims with no value are left out.
     *
     * @param  list<string>  $scopes
     * @param  bool  $groupDetails  Also release group_details, each group in full.
     * @return array<string, mixed>
     */
    public function forScopes(User $user, array $scopes, bool $groupDetails = false): array
    {
        $claims = [];

        if (in_array('profile', $scopes, true)) {
            $claims['name'] = $user->full_name ?: null;
            $claims['given_name'] = $user->first_name;
            $claims['family_name'] = $user->last_name;
        }

        if (in_array('email', $scopes, true)) {
            $claims['email'] = $user->email;
        }

        if (in_array('vatsim_details', $scopes, true)) {
            $claims['vatsim'] = $this->vatsim($user);
        }

        if (in_array('country', $scopes, true)) {
            $claims['country'] = $user->country;
        }

        if (in_array('groups', $scopes, true)) {
            $membership = $this->memberships->effectiveMembership($user);
            $claims['groups'] = array_map(strval(...), array_keys($membership));
            $claims['group_details'] = $groupDetails ? GroupResource::forMembership($membership) : null;
        }

        return Arr::whereNotNull($claims);
    }

    /**
     * The ids of every group in the member's effective membership.
     *
     * @return list<string>
     */
    public function groupIds(User $user): array
    {
        return array_map(strval(...), $this->memberships->effectiveGroupIds($user));
    }

    /**
     * The user API's vatsim block as a claim. Fields with no value are left out,
     * and so is an entry with no fields. The pilot rating id is stored as a
     * string, but the claim sends a number.
     *
     * @return array<string, array<string, mixed>>
     */
    private function vatsim(User $user): array
    {
        $entries = [
            'rating' => ['id' => $user->rating, 'short' => $user->rating_short, 'long' => $user->rating_long],
            'pilot_rating' => ['id' => (int) $user->pilot_rating, 'short' => $user->pilot_rating_short, 'long' => $user->pilot_rating_long],
            'region' => $this->place($user->region, $user->region_name),
            'division' => $this->place($user->division, $user->division_name),
            'subdivision' => $this->place($user->subdivision, $user->subdivision_name),
        ];

        return array_filter(array_map(Arr::whereNotNull(...), $entries));
    }

    /**
     * A region, division or subdivision. A name without an id is left out.
     *
     * @return array<string, string|null>
     */
    private function place(?string $id, ?string $name): array
    {
        return $id === null ? [] : ['id' => $id, 'name' => $name];
    }
}
