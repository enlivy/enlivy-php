<?php

declare(strict_types=1);

namespace Enlivy\Enums\Accounting;

use Enlivy\Enums\Concern\EnumValues;

enum BookDocumentKinds: string
{
    use EnumValues;

    case JOURNAL = 'journal';
    case GENERAL_LEDGER = 'general_ledger';
    case ACCOUNT_STATEMENT = 'account_statement';
    case TRIAL_BALANCE = 'trial_balance';
    case PARTNER_BALANCES = 'partner_balances';
    case PARTNER_STATEMENT = 'partner_statement';
    case SALES_JOURNAL = 'sales_journal';
    case PURCHASE_JOURNAL = 'purchase_journal';
    case MONEY_JOURNAL = 'money_journal';
    case INVENTORY_REGISTER = 'inventory_register';
    case REGISTER = 'register';
    case FISCAL_REGISTER = 'fiscal_register';
    case FINANCIAL_STATEMENTS = 'financial_statements';
    case GOODS_CARD = 'goods_card';
    case GOODS_BALANCE = 'goods_balance';
}
