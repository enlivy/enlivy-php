<?php

declare(strict_types=1);

namespace Enlivy\Enums\Engagement;

use Enlivy\Enums\Concern\EnumValues;

enum EnrollmentExitReasons: string
{
    use EnumValues;

    case OPTED_OUT = 'opted_out';
    case REPLIED = 'replied';
    case STOPPED_MATCHING = 'stopped_matching';
    case NO_ADDRESS = 'no_address';
    case PACK_MISSING = 'pack_missing';
    case NOT_CONNECTED = 'not_connected';
    case NOT_SENT = 'not_sent';
    case ADDRESS_SUPPRESSED = 'address_suppressed';
}
