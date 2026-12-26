<?php

declare(strict_types=1);

namespace Enlivy\Enums\Tax;

use Enlivy\Enums\Concern\EnumValues;

enum TaxReturnCorrectionStatuses: string
{
    use EnumValues;

    case PROPOSED = 'proposed';
    case APPROVED = 'approved';
    case DISMISSED = 'dismissed';
    case DECLARED = 'declared';
}
