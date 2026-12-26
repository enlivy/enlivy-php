<?php

declare(strict_types=1);

namespace Enlivy\Enums\Engagement;

use Enlivy\Enums\Concern\EnumValues;

enum OptOutSources: string
{
    use EnumValues;

    case ONE_CLICK = 'one_click';
    case PREFERENCES_PAGE = 'preferences_page';
    case MEMBER = 'member';
}
