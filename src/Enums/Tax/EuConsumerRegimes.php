<?php

declare(strict_types=1);

namespace Enlivy\Enums\Tax;

use Enlivy\Enums\Concern\EnumValues;

enum EuConsumerRegimes: string
{
    use EnumValues;

    case ORIGIN = 'origin';
    case THRESHOLD_EXCEEDED = 'threshold_exceeded';
    case DESTINATION = 'destination';
}
