<?php

declare(strict_types=1);

namespace Enlivy\Enums\Accounting;

use Enlivy\Enums\Concern\EnumValues;

enum BookFileFormats: string
{
    use EnumValues;

    case PDF = 'pdf';
    case CSV = 'csv';
}
