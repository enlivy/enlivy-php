<?php

declare(strict_types=1);

namespace Enlivy\Enums\Tax;

use Enlivy\Enums\Concern\EnumValues;

enum TaxEventRevenueTypes: string
{
    use EnumValues;

    case INTEREST = 'interest';
    case OTHER_OPERATING_INCOME = 'other_operating_income';
    case OTHER_FINANCIAL_INCOME = 'other_financial_income';
    case FIXED_ASSET_SALE = 'fixed_asset_sale';
    case DISCOUNTS_RECEIVED = 'discounts_received';
    case SUBSIDY = 'subsidy';
    case INSURANCE_COMPENSATION = 'insurance_compensation';
    case PROVISION_REVERSAL = 'provision_reversal';
    case EXCHANGE_DIFFERENCE = 'exchange_difference';
    case DIVIDENDS = 'dividends';
    case FOREIGN_INCOME_TAXED = 'foreign_income_taxed';
}
