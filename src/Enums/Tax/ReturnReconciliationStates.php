<?php

declare(strict_types=1);

namespace Enlivy\Enums\Tax;

use Enlivy\Enums\Concern\EnumValues;

enum ReturnReconciliationStates: string
{
    use EnumValues;

    case AGREES = 'agrees';
    case DIFFERS = 'differs';
    case NOT_COMPARED = 'not_compared';
}
