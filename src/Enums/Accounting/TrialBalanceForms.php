<?php

declare(strict_types=1);

namespace Enlivy\Enums\Accounting;

use Enlivy\Enums\Concern\EnumValues;

enum TrialBalanceForms: string
{
    use EnumValues;

    case FOUR_EQUALITIES = 'four_equalities';
    case FIVE_EQUALITIES = 'five_equalities';
}
