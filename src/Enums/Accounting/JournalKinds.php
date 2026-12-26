<?php

declare(strict_types=1);

namespace Enlivy\Enums\Accounting;

use Enlivy\Enums\Concern\EnumValues;

enum JournalKinds: string
{
    use EnumValues;

    case SALES = 'sales';
    case PURCHASES = 'purchases';
    case BANK = 'bank';
    case CASH = 'cash';
    case PAYROLL = 'payroll';
    case GENERAL = 'general';
    case OPENING = 'opening';
    case CLOSING = 'closing';
}
