<?php

declare(strict_types=1);

namespace Enlivy\Enums\Tax;

use Enlivy\Enums\Concern\EnumValues;

enum ReturnDocumentDifferences: string
{
    use EnumValues;

    case ONLY_IN_RETURN = 'only_in_return';
    case ONLY_IN_RECORDS = 'only_in_records';
    case WITHOUT_TREATMENT = 'without_treatment';
    case ANOTHER_PERIOD = 'another_period';
    case ANOTHER_AMOUNT = 'another_amount';
    case ANOTHER_LINE = 'another_line';
}
