<?php

declare(strict_types=1);

namespace Enlivy\Enums\Tax;

use Enlivy\Enums\Concern\EnumValues;

enum UnstatedModes: string
{
    use EnumValues;

    case CONFIRM = 'confirm';
    case WARN = 'warn';
}
