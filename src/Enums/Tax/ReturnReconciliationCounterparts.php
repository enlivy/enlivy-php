<?php

declare(strict_types=1);

namespace Enlivy\Enums\Tax;

use Enlivy\Enums\Concern\EnumValues;

enum ReturnReconciliationCounterparts: string
{
    use EnumValues;

    case COMPUTED = 'computed';
    case DOCUMENTS = 'documents';
    case ANOTHER_RETURN = 'another_return';
}
