<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Services\GroupMembershipResolver;
use App\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Collection;

class UserCollection extends JsonResource
{
    public function __construct(mixed $resource, private readonly GroupMembershipResolver $groups)
    {
        parent::__construct($resource);
    }

    /**
     * Transform the resource into an array.
     *
     * @param  Request  $request
     * @return array
     */
    public function toArray($request)
    {
        /** @var User $user */
        $user = $this->resource;

        // profile is OpenID Connect's counterpart of full_name. See docs/adr/0004-scope-model.md.
        $showName = $user->tokenCan('full_name') || $user->tokenCan('profile');
        $showCountry = $user->tokenCan('country');
        $showVatsim = $user->tokenCan('vatsim_details');

        return [

            'cid' => $user->id,

            'personal' => [
                'name_first' => $showName ? $user->first_name : null,

                'name_last' => $showName ? $user->last_name : null,

                'name_full' => $showName ? $user->full_name : null,

                'name_full_cid' => $showName ? "{$user->full_name} ({$user->id})" : null,

                'email' => $user->tokenCan('email') ? $user->email : null,

                'country' => [
                    'id' => $showCountry ? $user->country : null,
                    'name' => ($showCountry ? $user->country_name : null) ?? 'N/A',
                ],

            ],

            'vatsim' => [

                'rating' => [
                    'id' => $showVatsim ? $user->rating : null,
                    'short' => $showVatsim ? $user->rating_short : null,
                    'long' => $showVatsim ? $user->rating_long : null,
                ],

                'pilotrating' => [
                    'id' => $showVatsim ? $user->pilot_rating : null,
                    'short' => $showVatsim ? $user->pilot_rating_short : null,
                    'long' => $showVatsim ? $user->pilot_rating_long : null,
                ],

                'region' => [
                    'id' => $showVatsim ? $user->region : null,
                    'name' => ($showVatsim ? $user->region_name : null) ?? 'N/A',
                ],

                'division' => [
                    'id' => $showVatsim ? $user->division : null,
                    'name' => ($showVatsim ? $user->division_name : null) ?? 'N/A',
                ],

                'subdivision' => [
                    'id' => $showVatsim ? $user->subdivision : null,
                    'name' => ($showVatsim ? $user->subdivision_name : null) ?? 'N/A',
                ],

            ],

            'oauth' => [
                // We're not entirely sure what the purpose of this field is, at least
                // not for the time being.
                //
                // In Handover, a client making a request to the /api/user endpoint
                // isn't going to receive a valid response containing this field
                // *UNLESS* the token *IS* valid. Thus, if you're seeing this, you're
                // already on the other side of the airtight hatchway.
                //
                // Oh, and it's apparently meant to be a string.
                'token_valid' => 'true',
            ],

            'groups' => $this->when(
                $user->tokenCan('groups'),
                fn (): Collection => GroupResource::forMembership($this->groups->effectiveMembership($user))
            ),
        ];
    }
}
