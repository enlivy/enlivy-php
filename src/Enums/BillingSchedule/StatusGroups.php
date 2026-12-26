<?php

declare(strict_types=1);

namespace Enlivy\Enums\BillingSchedule;

use Enlivy\Enums\Concern\EnumValues;

enum StatusGroups: string
{
    use EnumValues;

    case ONGOING = 'ongoing';
    case PAYMENT_ISSUE = 'payment_issue';
    case ENDED = 'ended';
}
