<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Services\GroupMembershipResolver;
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
        // profile is OpenID Connect's counterpart of full_name. See docs/adr/0004-scope-model.md.
        $showName = $this->tokenCan('full_name') || $this->tokenCan('profile');

        return [

            'cid' => $this->id,

            'personal' => [
                'name_first' => $showName ? $this->first_name : null,

                'name_last' => $showName ? $this->last_name : null,

                'name_full' => $showName ? $this->full_name : null,

                'name_full_cid' => $showName ? "{$this->full_name} ({$this->id})" : null,

                'email' => ($this->tokenCan('email')) ? $this->email : null,

                'country' => [
                    'id' => ($this->tokenCan('country')) ? $this->country : null,
                    'name' => 'N/A',
                ],

            ],

            'vatsim' => [

                'rating' => [
                    'id' => ($this->tokenCan('vatsim_details')) ? $this->rating : null,
                    'short' => ($this->tokenCan('vatsim_details')) ? $this->rating_short : null,
                    'long' => ($this->tokenCan('vatsim_details')) ? $this->rating_long : null,
                ],

                'pilotrating' => [
                    'id' => ($this->tokenCan('vatsim_details')) ? $this->pilot_rating : null,
                    'short' => ($this->tokenCan('vatsim_details')) ? $this->pilot_rating_short : null,
                    'long' => ($this->tokenCan('vatsim_details')) ? $this->pilot_rating_long : null,
                ],

                'region' => [
                    'id' => ($this->tokenCan('vatsim_details')) ? $this->region : null,
                    'name' => 'N/A',
                ],

                'division' => [
                    'id' => ($this->tokenCan('vatsim_details')) ? $this->division : null,
                    'name' => 'N/A',
                ],

                'subdivision' => [
                    'id' => ($this->tokenCan('vatsim_details')) ? $this->subdivision : null,
                    'name' => 'N/A',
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
                $this->tokenCan('groups'),
                fn (): Collection => GroupResource::forMembership($this->groups->effectiveMembership($this->resource))
            ),
        ];
    }
}
