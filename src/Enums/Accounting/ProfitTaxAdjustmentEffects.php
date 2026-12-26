<?php

declare(strict_types=1);

namespace Enlivy\Enums\Accounting;

use Enlivy\Enums\Concern\EnumValues;

enum ProfitTaxAdjustmentEffects: string
{
    use EnumValues;

    case ADDS = 'adds';
    case DEDUCTS = 'deducts';
    case REDUCES_TAX = 'reduces_tax';
}
