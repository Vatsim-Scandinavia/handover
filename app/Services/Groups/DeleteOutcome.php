<?php

declare(strict_types=1);

namespace App\Services\Groups;

enum DeleteOutcome
{
    case Deleted;
    case RequiredByClients;
    case HasMembers;
}
