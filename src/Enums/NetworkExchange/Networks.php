<?php

declare(strict_types=1);

namespace Enlivy\Enums\NetworkExchange;

use Enlivy\Enums\Concern\EnumValues;

enum Networks: string
{
    use EnumValues;

    case ANAF = 'anaf';
}
