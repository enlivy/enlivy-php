<?php

declare(strict_types=1);

namespace Enlivy\Enums\Tax;

use Enlivy\Enums\Concern\EnumValues;

enum ReturnFileHandovers: string
{
    use EnumValues;

    case FILE = 'file';
    case RENDERED_PDF = 'rendered_pdf';
}
