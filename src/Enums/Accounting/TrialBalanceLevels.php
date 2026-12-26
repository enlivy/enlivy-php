<?php

declare(strict_types=1);

namespace Enlivy\Enums\Accounting;

use Enlivy\Enums\Concern\EnumValues;

enum TrialBalanceLevels: string
{
    use EnumValues;

    case SYNTHETIC = 'synthetic';
    case ANALYTIC = 'analytic';
    case PARTNER = 'partner';
}
