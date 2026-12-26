<?php

declare(strict_types=1);

namespace Enlivy\Enums\Accounting;

use Enlivy\Enums\Concern\EnumValues;

enum AssetBookKinds: string
{
    use EnumValues;

    case FIXED_ASSET = 'fixed_asset';
    case LOW_VALUE_ITEM = 'low_value_item';
    case GOODS_FOR_RESALE = 'goods_for_resale';
}
