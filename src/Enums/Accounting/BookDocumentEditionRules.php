<?php

declare(strict_types=1);

namespace Enlivy\Enums\Accounting;

use Enlivy\Enums\Concern\EnumValues;

enum BookDocumentEditionRules: string
{
    use EnumValues;

    case PERIOD_COVERED = 'period_covered';
    case PERIOD_START = 'period_start';
    case FISCAL_YEAR_START = 'fiscal_year_start';
    case DAY_OF_APPLICATION = 'day_of_application';
    case NOT_STATED = 'not_stated';
    case NO_MODEL = 'no_model';
}
