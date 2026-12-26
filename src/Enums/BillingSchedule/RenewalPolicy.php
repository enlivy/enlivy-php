<?php

declare(strict_types=1);

namespace Enlivy\Enums\BillingSchedule;

use Enlivy\Enums\Concern\EnumValues;

enum RenewalPolicy: string
{
    use EnumValues;

    case ON_CYCLE_DATE = 'on_cycle_date';
    case FROM_PAYMENT_DATE = 'from_payment_date';
}
