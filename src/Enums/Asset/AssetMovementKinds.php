<?php

declare(strict_types=1);

namespace Enlivy\Enums\Asset;

use Enlivy\Enums\Concern\EnumValues;

enum AssetMovementKinds: string
{
    use EnumValues;

    case ACQUISITION = 'acquisition';
    case TRANSFER = 'transfer';
    case HANDOVER = 'handover';
    case RETURN = 'return';
    case DISPOSAL = 'disposal';
}
