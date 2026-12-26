<?php

declare(strict_types=1);

namespace Enlivy\Enums\Accounting;

use Enlivy\Enums\Concern\EnumValues;

enum BookFileDeletionReasons: string
{
    use EnumValues;

    case FILE_MISSING = 'file_missing';
    case FILE_DAMAGED = 'file_damaged';
    case WRONG_COPY = 'wrong_copy';
    case OTHER = 'other';
}
