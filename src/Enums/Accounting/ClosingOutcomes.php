<?php

declare(strict_types=1);

namespace Enlivy\Enums\Accounting;

use Enlivy\Enums\Concern\EnumValues;

enum ClosingOutcomes: string
{
    use EnumValues;

    case PROPOSED = 'proposed';
    case NOTHING_TO_CLOSE = 'nothing_to_close';
    case NOT_DUE = 'not_due';
    case SKIPPED = 'skipped';
}
