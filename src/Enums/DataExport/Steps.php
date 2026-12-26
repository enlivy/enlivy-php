<?php

declare(strict_types=1);

namespace Enlivy\Enums\DataExport;

use Enlivy\Enums\Concern\EnumValues;

enum Steps: string
{
    use EnumValues;

    case WAITING = 'waiting';
    case READING = 'reading';
    case ZIPPING = 'zipping';
    case COMPLETED = 'completed';
    case STOPPED = 'stopped';
}
