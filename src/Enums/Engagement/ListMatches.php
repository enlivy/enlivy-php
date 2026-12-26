<?php

declare(strict_types=1);

namespace Enlivy\Enums\Engagement;

use Enlivy\Enums\Concern\EnumValues;

enum ListMatches: string
{
    use EnumValues;

    case ALL = 'all';
    case ANY = 'any';
}
