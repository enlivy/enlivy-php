<?php

declare(strict_types=1);

namespace Enlivy\Enums\Accounting;

use Enlivy\Enums\Concern\EnumValues;

enum ProfitTaxAdjustmentStatuses: string
{
    use EnumValues;

    case PROPOSED = 'proposed';
    case APPROVED = 'approved';
    case DISMISSED = 'dismissed';
}
