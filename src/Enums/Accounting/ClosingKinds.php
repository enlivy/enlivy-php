<?php

declare(strict_types=1);

namespace Enlivy\Enums\Accounting;

use Enlivy\Enums\Concern\EnumValues;

enum ClosingKinds: string
{
    use EnumValues;

    case RETAINED_EARNINGS = 'retained_earnings';
    case DEPRECIATION = 'depreciation';
    case SPREAD_RELEASE = 'spread_release';
    case LOW_VALUE_ITEMS = 'low_value_items';
    case VAT = 'vat';
    case VAT_CREDIT_APPLIED = 'vat_credit_applied';
    case VAT_ROUNDING = 'vat_rounding';
    case REVALUATION = 'revaluation';
    case PROFIT_TAX = 'profit_tax';
    case REVENUE_TAX = 'revenue_tax';
    case PROFIT_OR_LOSS = 'profit_or_loss';
}
