<?php

declare(strict_types=1);

namespace Enlivy\Enums\Tax;

use Enlivy\Enums\Concern\EnumValues;

enum UnstatedKinds: string
{
    use EnumValues;

    case EMPTY = 'empty';
    case PREFILLED = 'prefilled';
    case ASSUMED = 'assumed';
    case ABSENT_CASE = 'absent_case';
}
