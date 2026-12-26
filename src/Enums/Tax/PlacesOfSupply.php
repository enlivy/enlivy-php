<?php

declare(strict_types=1);

namespace Enlivy\Enums\Tax;

use Enlivy\Enums\Concern\EnumValues;

enum PlacesOfSupply: string
{
    use EnumValues;

    case SELLER_COUNTRY = 'seller_country';
    case CUSTOMER_COUNTRY = 'customer_country';
    case OUTSIDE_EU = 'outside_eu';
}
