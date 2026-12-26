<?php

declare(strict_types=1);

namespace Enlivy\Enums\Tax;

use Enlivy\Enums\Concern\EnumValues;

enum TaxReturnCorrectionSources: string
{
    use EnumValues;

    case DETECTED = 'detected';
    case STATED = 'stated';
}
