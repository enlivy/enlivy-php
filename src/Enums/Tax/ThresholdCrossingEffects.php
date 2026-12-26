<?php

declare(strict_types=1);

namespace Enlivy\Enums\Tax;

use Enlivy\Enums\Concern\EnumValues;

enum ThresholdCrossingEffects: string
{
    use EnumValues;

    case CROSSING_TRANSACTION = 'crossing_transaction';
    case DAY_AFTER_CROSSING = 'day_after_crossing';
    case NEXT_MONTH = 'next_month';
    case NEXT_YEAR = 'next_year';
    case CROSSING_EXCESS = 'crossing_excess';
    case CROSSING_QUARTER = 'crossing_quarter';
}
