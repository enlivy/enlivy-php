<?php

declare(strict_types=1);

namespace Enlivy\Enums\Engagement;

use Enlivy\Enums\Concern\EnumValues;

enum EmailHeldReasons: string
{
    use EnumValues;

    case RATE_LIMITED = 'rate_limited';
    case PACK_MISSING = 'pack_missing';
    case NOT_CONNECTED = 'not_connected';
}
