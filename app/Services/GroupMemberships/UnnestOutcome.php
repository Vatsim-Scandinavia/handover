<?php

declare(strict_types=1);

namespace App\Services\GroupMemberships;

enum UnnestOutcome
{
    case Unnested;
    case NotNested;
}
