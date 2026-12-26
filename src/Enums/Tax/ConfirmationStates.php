<?php

declare(strict_types=1);

namespace Enlivy\Enums\Tax;

use Enlivy\Enums\Concern\EnumValues;

enum ConfirmationStates: string
{
    use EnumValues;

    case CONFIRMED = 'confirmed';
    case VOIDED = 'voided';
    case UNCONFIRMED = 'unconfirmed';
}
