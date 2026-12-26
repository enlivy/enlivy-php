<?php

declare(strict_types=1);

namespace Enlivy\Enums\MessageDelivery;

use Enlivy\Enums\Concern\EnumValues;

enum MessageChannels: string
{
    use EnumValues;

    case EMAIL = 'email';
    case SMS = 'sms';
}
