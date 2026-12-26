<?php

declare(strict_types=1);

namespace Enlivy\Enums\NetworkExchange;

use Enlivy\Enums\Concern\EnumValues;

enum Responses: string
{
    use EnumValues;

    case OBJECTED = 'objected';
}
