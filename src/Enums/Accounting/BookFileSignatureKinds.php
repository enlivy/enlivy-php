<?php

declare(strict_types=1);

namespace Enlivy\Enums\Accounting;

use Enlivy\Enums\Concern\EnumValues;

enum BookFileSignatureKinds: string
{
    use EnumValues;

    case HANDWRITTEN_SCAN = 'handwritten_scan';
    case ELECTRONIC = 'electronic';
}
