<?php

declare(strict_types=1);

namespace Enlivy\Enums\BillingSchedule;

use Enlivy\Enums\Concern\EnumValues;

enum Statuses: string
{
    use EnumValues;

    case PENDING = 'pending';
    case ACTIVE = 'active';
    case PAYMENT_METHOD_REQUIRED = 'payment_method_required';
    case PAYMENT_FAILED = 'payment_failed';
    case PAUSED = 'paused';
    case AWAITING_PAYMENT = 'awaiting_payment';
    case COMPLETED = 'completed';
    case CANCELLED = 'cancelled';
}
