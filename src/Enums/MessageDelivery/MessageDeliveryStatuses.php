<?php

declare(strict_types=1);

namespace Enlivy\Enums\MessageDelivery;

use Enlivy\Enums\Concern\EnumValues;

enum MessageDeliveryStatuses: string
{
    use EnumValues;

    case PENDING = 'pending';
    case ACCEPTED = 'accepted';
    case SENT = 'sent';
    case DELIVERED = 'delivered';
    case UNDELIVERED = 'undelivered';
    case FAILED = 'failed';
    case UNKNOWN = 'unknown';
    case BOUNCED = 'bounced';
    case COMPLAINED = 'complained';
    case SUPPRESSED = 'suppressed';
}
