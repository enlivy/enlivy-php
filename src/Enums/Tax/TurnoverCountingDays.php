<?php

declare(strict_types=1);

namespace Enlivy\Enums\Tax;

use Enlivy\Enums\Concern\EnumValues;

enum TurnoverCountingDays: string
{
    use EnumValues;

    case SUPPLIED = 'supplied';
    case COLLECTED = 'collected';
}
