<?php

declare(strict_types=1);

namespace Enlivy\Enums\Accounting;

use Enlivy\Enums\Concern\EnumValues;

enum OpeningImportFormats: string
{
    use EnumValues;

    case CSV = 'csv';
    case SPREADSHEET = 'spreadsheet';
}
