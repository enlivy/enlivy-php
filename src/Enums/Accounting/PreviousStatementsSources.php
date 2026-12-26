<?php

declare(strict_types=1);

namespace Enlivy\Enums\Accounting;

use Enlivy\Enums\Concern\EnumValues;

enum PreviousStatementsSources: string
{
    use EnumValues;

    case WRITTEN = 'written';
    case UPLOADED = 'uploaded';
    case NOT_NEEDED = 'not_needed';
}
