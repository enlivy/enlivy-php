<?php

declare(strict_types=1);

namespace Enlivy\Enums\Accounting;

use Enlivy\Enums\Concern\EnumValues;

enum StatementColumnUnits: string
{
    use EnumValues;

    case AMOUNT = 'amount';
    case COUNT = 'count';
    case PERCENT = 'percent';
}
