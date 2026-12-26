<?php

declare(strict_types=1);

namespace Enlivy\Enums\Tax;

use Enlivy\Enums\Concern\EnumValues;

enum ReturnCorrectionRoutes: string
{
    use EnumValues;

    case LATER_RETURN = 'later_return';
    case RESTATEMENT = 'restatement';
    case REPLACEMENT = 'replacement';
}
