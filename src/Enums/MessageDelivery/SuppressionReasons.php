<?php

declare(strict_types=1);

namespace Enlivy\Enums\MessageDelivery;

use Enlivy\Enums\Concern\EnumValues;

enum SuppressionReasons: string
{
    use EnumValues;

    case BOUNCED = 'bounced';
    case COMPLAINED = 'complained';
    case OPTED_OUT = 'opted_out';
}
