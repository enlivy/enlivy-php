<?php

declare(strict_types=1);

namespace Enlivy\Enums\Accounting;

use Enlivy\Enums\Concern\EnumValues;

enum PostingRuleSubjects: string
{
    use EnumValues;

    case BANK_ACCOUNT = 'bank_account';
    case BANK_TRANSACTION_COST_TYPE = 'bank_transaction_cost_type';
    case USER = 'user';
}
