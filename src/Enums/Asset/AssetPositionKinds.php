<?php

declare(strict_types=1);

namespace Enlivy\Enums\Asset;

use Enlivy\Enums\Concern\EnumValues;

enum AssetPositionKinds: string
{
    use EnumValues;

    case PLACE = 'place';
    case HOLDER = 'holder';
}
