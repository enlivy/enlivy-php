<?php

declare(strict_types=1);

namespace Enlivy\Enums\Accounting;

use Enlivy\Enums\Concern\EnumValues;

enum ReversalMethods: string
{
    use EnumValues;

    case OPPOSITE_SIDE = 'opposite_side';
    case NEGATIVE_AMOUNT = 'negative_amount';
}
