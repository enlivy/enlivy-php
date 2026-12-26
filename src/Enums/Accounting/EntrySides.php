<?php

declare(strict_types=1);

namespace Enlivy\Enums\Accounting;

use Enlivy\Enums\Concern\EnumValues;

enum EntrySides: string
{
    use EnumValues;

    case DEBIT = 'debit';
    case CREDIT = 'credit';
}
