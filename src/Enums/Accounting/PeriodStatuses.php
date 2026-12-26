<?php

declare(strict_types=1);

namespace Enlivy\Enums\Accounting;

use Enlivy\Enums\Concern\EnumValues;

enum PeriodStatuses: string
{
    use EnumValues;

    case OPEN = 'open';
    case CLOSED = 'closed';
}
