<?php

declare(strict_types=1);

namespace Enlivy\Enums\Accounting;

use Enlivy\Enums\Concern\EnumValues;

enum BookFileOrigins: string
{
    use EnumValues;

    case RENDERED = 'rendered';
    case UPLOADED = 'uploaded';
}
