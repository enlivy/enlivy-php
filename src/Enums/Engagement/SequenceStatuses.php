<?php

declare(strict_types=1);

namespace Enlivy\Enums\Engagement;

use Enlivy\Enums\Concern\EnumValues;

enum SequenceStatuses: string
{
    use EnumValues;

    case PAUSED = 'paused';
    case LIVE = 'live';
}
