<?php

declare(strict_types=1);

namespace Enlivy\Enums\Tax;

use Enlivy\Enums\Concern\EnumValues;

enum ReturnFileSources: string
{
    use EnumValues;

    case WRITTEN = 'written';
    case UPLOADED = 'uploaded';
}
