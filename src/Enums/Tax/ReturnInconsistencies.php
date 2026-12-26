<?php

declare(strict_types=1);

namespace Enlivy\Enums\Tax;

use Enlivy\Enums\Concern\EnumValues;

enum ReturnInconsistencies: string
{
    use EnumValues;

    case MISSING_NUMBERS = 'missing_numbers';
    case REPEATED_DOCUMENT = 'repeated_document';
    case UNPUBLISHED_EXCHANGE_RATE = 'unpublished_exchange_rate';
    case CONFLICTING_COUNTRY = 'conflicting_country';
    case CONFLICTING_SUPPLY_TYPE = 'conflicting_supply_type';
}
