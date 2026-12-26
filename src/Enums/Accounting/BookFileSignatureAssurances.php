<?php

declare(strict_types=1);

namespace Enlivy\Enums\Accounting;

use Enlivy\Enums\Concern\EnumValues;

enum BookFileSignatureAssurances: string
{
    use EnumValues;

    case STATED = 'stated';
    case READ_NOT_VALIDATED = 'read_not_validated';
}
