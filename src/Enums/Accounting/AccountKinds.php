<?php

declare(strict_types=1);

namespace Enlivy\Enums\Accounting;

use Enlivy\Enums\Concern\EnumValues;

enum AccountKinds: string
{
    use EnumValues;

    case ASSET = 'asset';
    case LIABILITY = 'liability';
    case EQUITY = 'equity';
    case INCOME = 'income';
    case EXPENSE = 'expense';
    case ASSET_OR_LIABILITY = 'asset_or_liability';
    case OFF_BALANCE = 'off_balance';
}
