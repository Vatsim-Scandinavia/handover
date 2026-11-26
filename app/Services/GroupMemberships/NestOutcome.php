<?php

declare(strict_types=1);

namespace App\Services\GroupMemberships;

enum NestOutcome
{
    case Nested;
    case AlreadyNested;
    case IntoItself;
    case WouldCycle;
}
