<?php

declare(strict_types=1);

namespace Enlivy\Enums\Accounting;

use Enlivy\Enums\Concern\EnumValues;

enum OpeningImportRowStates: string
{
    use EnumValues;

    case MATCHED = 'matched';
    case FOLDED = 'folded';
    case TOTAL_ROW = 'total_row';
    case NOT_AN_ACCOUNT = 'not_an_account';
    case ZERO_BALANCE = 'zero_balance';
    case SKIPPED = 'skipped';
    case ACCOUNT_NOT_IN_CHART = 'account_not_in_chart';
    case ACCOUNT_NOT_POSTABLE = 'account_not_postable';
    case ANALYTIC_NOT_IN_CHART = 'analytic_not_in_chart';
    case PARENT_HAS_ANALYTICS = 'parent_has_analytics';
    case CONTROL_LINE_WITHOUT_PARTNER = 'control_line_without_partner';
    case PARTNER_NOT_STATED = 'partner_not_stated';
    case FOREIGN_AMOUNT_MISSING = 'foreign_amount_missing';
    case INCOME_OR_EXPENSE_BALANCE = 'income_or_expense_balance';
}
