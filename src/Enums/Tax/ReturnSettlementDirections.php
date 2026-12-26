<?php

declare(strict_types=1);

namespace Enlivy\Enums\Tax;

use Enlivy\Enums\Concern\EnumValues;

enum ReturnSettlementDirections: string
{
    use EnumValues;

    case TO_PAY = 'to_pay';
    case TO_RECOVER = 'to_recover';
    case NOTHING = 'nothing';
}
