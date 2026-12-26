<?php

declare(strict_types=1);

namespace Enlivy\Enums\Proposal;

use Enlivy\Enums\Concern\EnumValues;

enum StatusGroups: string
{
    use EnumValues;

    case OPEN = 'open';
    case WON = 'won';
    case LOST = 'lost';
}
