<?php

declare(strict_types=1);

namespace Enlivy\Enums\Invoice;

use Enlivy\Enums\Concern\EnumValues;

enum StatusGroups: string
{
    use EnumValues;

    case ISSUED = 'issued';
    case UNPAID = 'unpaid';
    case SETTLED = 'settled';
}
