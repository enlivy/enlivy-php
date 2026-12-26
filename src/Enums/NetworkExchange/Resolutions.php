<?php

declare(strict_types=1);

namespace Enlivy\Enums\NetworkExchange;

use Enlivy\Enums\Concern\EnumValues;

enum Resolutions: string
{
    use EnumValues;

    case CORRECTED = 'corrected';
    case RESOLVED = 'resolved';
}
