<?php

declare(strict_types=1);

namespace Enlivy\Enums\Accounting;

use Enlivy\Enums\Concern\EnumValues;

enum ProfitTaxAdjustmentSources: string
{
    use EnumValues;

    case DETERMINED = 'determined';
    case STATED = 'stated';
}
