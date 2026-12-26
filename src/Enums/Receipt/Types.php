<?php

declare(strict_types=1);

namespace Enlivy\Enums\Receipt;

use Enlivy\Enums\Concern\EnumValues;

enum Types: string
{
    use EnumValues;

    case STANDARD = 'standard';
    case PAYMENT_CONFIRMATION = 'payment_confirmation';
}
