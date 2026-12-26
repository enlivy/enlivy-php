<?php

declare(strict_types=1);

namespace Enlivy\Enums\Tax;

use Enlivy\Enums\Concern\EnumValues;

enum ReturnPreviewStates: string
{
    use EnumValues;

    case READY = 'ready';
    case INCOMPLETE = 'incomplete';
    case UNCONFIRMED = 'unconfirmed';
    case REFUSED = 'refused';
}
