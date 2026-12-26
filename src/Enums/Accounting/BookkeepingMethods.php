<?php

declare(strict_types=1);

namespace Enlivy\Enums\Accounting;

use Enlivy\Enums\Concern\EnumValues;

enum BookkeepingMethods: string
{
    use EnumValues;

    case DOUBLE_ENTRY = 'double_entry';
    case SINGLE_ENTRY = 'single_entry';
}
