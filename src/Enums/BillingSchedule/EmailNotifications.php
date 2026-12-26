<?php

declare(strict_types=1);

namespace Enlivy\Enums\BillingSchedule;

use Enlivy\Enums\Concern\EnumValues;

enum EmailNotifications: string
{
    use EnumValues;

    case PAYMENT_UPCOMING = 'payment_upcoming';
    case INVOICE = 'invoice';
    case INVOICE_PAYMENT_REMINDER = 'invoice_payment_reminder';
    case BILLING_SCHEDULE_STARTED = 'billing_schedule_started';
    case BILLING_SCHEDULE_PAYMENT_FAILED = 'billing_schedule_payment_failed';
    case BILLING_SCHEDULE_CANCELLED = 'billing_schedule_cancelled';
    case INVOICE_PAYMENT_RECEIVED = 'invoice_payment_received';
}
