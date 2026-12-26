<?php

declare(strict_types=1);

namespace Enlivy\Enums\NetworkExchange;

use Enlivy\Enums\Concern\EnumValues;

enum Kinds: string
{
    use EnumValues;

    case DOCUMENT = 'document';
    case RESPONSE = 'response';
}
