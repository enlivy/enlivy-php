<?php

declare(strict_types=1);

namespace Enlivy\Enums\Accounting;

use Enlivy\Enums\Concern\EnumValues;

enum BookFileRetentions: string
{
    use EnumValues;

    case TEMPORARY = 'temporary';
    case KEPT = 'kept';
}
