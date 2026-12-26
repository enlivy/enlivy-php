<?php

declare(strict_types=1);

namespace Enlivy\Enums\Accounting;

use Enlivy\Enums\Concern\EnumValues;

enum AccountControls: string
{
    use EnumValues;

    case CUSTOMERS = 'customers';
    case SUPPLIERS = 'suppliers';
    case VAT = 'vat';
    case BANK = 'bank';
}
