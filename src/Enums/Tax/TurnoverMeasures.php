<?php

declare(strict_types=1);

namespace Enlivy\Enums\Tax;

use Enlivy\Enums\Concern\EnumValues;

enum TurnoverMeasures: string
{
    use EnumValues;

    case NET = 'net';
    case GROSS = 'gross';
}
