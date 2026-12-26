<?php

declare(strict_types=1);

namespace Enlivy\Enums\Engagement;

use Enlivy\Enums\Concern\EnumValues;

enum EmailKinds: string
{
    use EnumValues;

    case ONE_OFF = 'one_off';
    case EVERGREEN = 'evergreen';
}
