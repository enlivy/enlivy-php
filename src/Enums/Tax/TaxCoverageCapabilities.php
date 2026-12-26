<?php

declare(strict_types=1);

namespace Enlivy\Enums\Tax;

use Enlivy\Enums\Concern\EnumValues;

enum TaxCoverageCapabilities: string
{
    use EnumValues;

    case TRACK_DEADLINES = 'track_deadlines';
    case COMPUTE_FIGURES = 'compute_figures';
    case PREVIEW_RETURN = 'preview_return';
    case WRITE_FILE = 'write_file';
    case OFFICIAL_CHECK = 'official_check';
    case RECONCILE_RETURN = 'reconcile_return';
    case CORRECT_RETURN = 'correct_return';
}
