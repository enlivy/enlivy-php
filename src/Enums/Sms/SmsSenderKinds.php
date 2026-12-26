<?php

declare(strict_types=1);

namespace Enlivy\Enums\Sms;

use Enlivy\Enums\Concern\EnumValues;

enum SmsSenderKinds: string
{
    use EnumValues;

    case PHONE_NUMBER = 'phone_number';
    case ALPHANUMERIC = 'alphanumeric';
    case SHORT_CODE = 'short_code';
    case PROVIDER_POOL = 'provider_pool';
}
