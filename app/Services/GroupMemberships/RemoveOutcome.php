<?php

declare(strict_types=1);

namespace App\Services\GroupMemberships;

enum RemoveOutcome
{
    case Removed;
    case NotMember;
    case LastAdminGroupMember;
}
