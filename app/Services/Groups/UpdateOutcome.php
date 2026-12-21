<?php

declare(strict_types=1);

namespace App\Services\Groups;

enum UpdateOutcome
{
    case Updated;
    case LastAdmin;
}
