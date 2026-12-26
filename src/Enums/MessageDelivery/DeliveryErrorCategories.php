<?php

declare(strict_types=1);

namespace Enlivy\Enums\MessageDelivery;

use Enlivy\Enums\Concern\EnumValues;

enum DeliveryErrorCategories: string
{
    use EnumValues;

    case CREDENTIAL_INVALID = 'credential_invalid';
    case SENDER_NOT_ALLOWED = 'sender_not_allowed';
    case SENDER_MISCONFIGURED = 'sender_misconfigured';
    case SENDER_UNREGISTERED = 'sender_unregistered';
    case DESTINATION_BLOCKED = 'destination_blocked';
    case PROVIDER_UNAVAILABLE = 'provider_unavailable';
    case RATE_LIMITED = 'rate_limited';
    case RECIPIENT_INVALID = 'recipient_invalid';
    case RECIPIENT_OPTED_OUT = 'recipient_opted_out';
    case UNREACHABLE = 'unreachable';
    case UNDELIVERABLE = 'undeliverable';
    case FILTERED = 'filtered';
    case UNKNOWN = 'unknown';
}
