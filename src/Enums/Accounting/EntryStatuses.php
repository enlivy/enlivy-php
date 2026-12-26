<?php

declare(strict_types=1);

namespace Enlivy\Enums\Accounting;

use Enlivy\Enums\Concern\EnumValues;

enum EntryStatuses: string
{
    use EnumValues;

    case PROPOSED = 'proposed';
    case POSTED = 'posted';
}
