<?php

declare(strict_types=1);

namespace Enlivy\Enums\Accounting;

use Enlivy\Enums\Concern\EnumValues;

enum EntryOrigins: string
{
    use EnumValues;

    case MANUAL = 'manual';
    case RULE = 'rule';
    case RUN = 'run';
}
