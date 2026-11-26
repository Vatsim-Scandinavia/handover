<?php

declare(strict_types=1);

namespace App\Services\GroupMemberships;

enum AddOutcome
{
    case Added;
    case AlreadyMember;
}
