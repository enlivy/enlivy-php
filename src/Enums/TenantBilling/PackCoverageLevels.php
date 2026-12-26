<?php

declare(strict_types=1);

namespace Enlivy\Enums\TenantBilling;

use Enlivy\Enums\Concern\EnumValues;

enum PackCoverageLevels: string
{
    use EnumValues;

    case SUPPORTED = 'supported';
    case PARTIAL = 'partial';
    case PLANNED = 'planned';
    case UNSUPPORTED = 'unsupported';
}
