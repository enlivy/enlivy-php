<?php

declare(strict_types=1);

namespace Enlivy\Enums\Accounting;

use Enlivy\Enums\Concern\EnumValues;

enum AssetCostKinds: string
{
    use EnumValues;

    case DISPOSAL = 'disposal';
    case RETURN = 'return';
    case PRICE_CHANGE = 'price_change';
}
