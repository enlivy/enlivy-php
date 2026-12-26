<?php

declare(strict_types=1);

namespace Enlivy\Enums\Engagement;

use Enlivy\Enums\Concern\EnumValues;

enum ListRuleTypes: string
{
    use EnumValues;

    case GROUP = 'group';
    case PERSON = 'person';
    case HAS = 'has';
    case HAS_NONE = 'has_none';
    case PROSPECT = 'prospect';
}
