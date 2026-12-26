<?php

declare(strict_types=1);

namespace Enlivy\Enums\Tax;

use Enlivy\Enums\Concern\EnumValues;

enum ThresholdStandings: string
{
    use EnumValues;

    case UNDER = 'under';
    case IN_TOLERANCE = 'in_tolerance';
    case CROSSED = 'crossed';
}
