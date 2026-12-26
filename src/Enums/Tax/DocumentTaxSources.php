<?php

declare(strict_types=1);

namespace Enlivy\Enums\Tax;

use Enlivy\Enums\Concern\EnumValues;

enum DocumentTaxSources: string
{
    use EnumValues;

    case DETERMINED = 'determined';
    case STATED = 'stated';
}
