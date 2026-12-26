<?php

declare(strict_types=1);

namespace Enlivy\Enums\Engagement;

use Enlivy\Enums\Concern\EnumValues;

enum ListRuleConditions: string
{
    use EnumValues;

    case IS = 'is';
    case IS_NOT = 'is_not';
    case IN = 'in';
    case NOT_IN = 'not_in';
    case IS_SET = 'is_set';
    case IS_NOT_SET = 'is_not_set';
    case WITHIN_LAST_DAYS = 'within_last_days';
}
