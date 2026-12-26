<?php

declare(strict_types=1);

namespace Enlivy\Enums\Accounting;

use Enlivy\Enums\Concern\EnumValues;

enum PeriodNextSteps: string
{
    use EnumValues;

    case FIX_SKIPPED = 'fix_skipped';
    case POST_ENTRIES = 'post_entries';
    case PREPARE_AGAIN = 'prepare_again';
    case ISSUE_GOODS = 'issue_goods';
    case CONFIRM_RETURNS = 'confirm_returns';
    case CLOSE = 'close';
    case NOTHING = 'nothing';
}
