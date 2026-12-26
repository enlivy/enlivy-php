<?php

declare(strict_types=1);

namespace Enlivy\Enums\Asset;

use Enlivy\Enums\Concern\EnumValues;

enum AssetPurposes: string
{
    use EnumValues;

    case OWN_USE = 'own_use';
    case RENTAL = 'rental';
    case INVESTMENT = 'investment';
    case SALE = 'sale';
}
