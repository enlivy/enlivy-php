<?php

declare(strict_types=1);

namespace Enlivy\Enums\Accounting;

use Enlivy\Enums\Concern\EnumValues;

enum PostingRoles: string
{
    use EnumValues;

    case RECEIVABLES = 'receivables';
    case PAYABLES = 'payables';
    case VAT_COLLECTED = 'vat_collected';
    case VAT_DEDUCTIBLE = 'vat_deductible';
    case VAT_NOT_YET_CHARGEABLE = 'vat_not_yet_chargeable';
    case VAT_PAYABLE = 'vat_payable';
    case VAT_RECEIVABLE = 'vat_receivable';
    case REVENUE = 'revenue';
    case EXPENSE = 'expense';
    case BANK = 'bank';
    case CASH = 'cash';
    case BANK_FOREIGN_CURRENCY = 'bank_foreign_currency';
    case CASH_FOREIGN_CURRENCY = 'cash_foreign_currency';
    case PAYMENT_PROCESSOR = 'payment_processor';
    case CASH_REGISTER_CLEARING = 'cash_register_clearing';
    case EXCHANGE_GAIN = 'exchange_gain';
    case EXCHANGE_LOSS = 'exchange_loss';
    case INTERNAL_TRANSFERS = 'internal_transfers';
    case WAGES_PAYABLE = 'wages_payable';
    case UNDECIDED = 'undecided';
    case PROFIT_OR_LOSS = 'profit_or_loss';
    case PROFIT_APPROPRIATION = 'profit_appropriation';
    case RETAINED_EARNINGS = 'retained_earnings';
    case WAGES_EXPENSE = 'wages_expense';
    case PENSION_CONTRIBUTION_PAYABLE = 'pension_contribution_payable';
    case HEALTH_CONTRIBUTION_PAYABLE = 'health_contribution_payable';
    case WAGE_INCOME_TAX_PAYABLE = 'wage_income_tax_payable';
    case EMPLOYER_CONTRIBUTION_EXPENSE = 'employer_contribution_expense';
    case EMPLOYER_CONTRIBUTION_PAYABLE = 'employer_contribution_payable';
    case WAGE_ADVANCES = 'wage_advances';
    case WAGE_DEDUCTIONS_PAYABLE = 'wage_deductions_payable';
    case VAT_ROUNDING_EXPENSE = 'vat_rounding_expense';
    case VAT_ROUNDING_INCOME = 'vat_rounding_income';
    case PROFIT_TAX_EXPENSE = 'profit_tax_expense';
    case PROFIT_TAX_PAYABLE = 'profit_tax_payable';
    case REVENUE_TAX_EXPENSE = 'revenue_tax_expense';
    case REVENUE_TAX_PAYABLE = 'revenue_tax_payable';
    case TAX_PENALTIES = 'tax_penalties';
    case DEPRECIATION_EXPENSE = 'depreciation_expense';
    case PREPAID_EXPENSES = 'prepaid_expenses';
    case DEFERRED_INCOME = 'deferred_income';
    case LOW_VALUE_ITEMS = 'low_value_items';
    case LOW_VALUE_ITEMS_EXPENSE = 'low_value_items_expense';
    case LOW_VALUE_ITEMS_IN_USE = 'low_value_items_in_use';
    case GOODS_FOR_RESALE = 'goods_for_resale';
    case COST_OF_GOODS_SOLD = 'cost_of_goods_sold';
    case ADVANCES_RECEIVED = 'advances_received';
    case ADVANCES_PAID = 'advances_paid';
    case EXPENSE_ADVANCES = 'expense_advances';
}
