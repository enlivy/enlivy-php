<?php

declare(strict_types=1);

namespace Enlivy\Enums\User;

use Enlivy\Enums\Concern\EnumValues;

enum Kinds: string
{
    use EnumValues;

    case INDIVIDUAL = 'individual';
    case ORGANIZATION = 'organization';
    case AGENT = 'agent';
}
