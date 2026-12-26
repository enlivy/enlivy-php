<?php

declare(strict_types=1);

namespace Enlivy\Enums\BillingSchedule;

use Enlivy\Enums\Concern\EnumValues;

enum MigrationBlockers: string
{
    use EnumValues;

    case NOT_PROVIDER_MANAGED = 'not_provider_managed';
    case PROVIDER_NOT_CONNECTED = 'provider_not_connected';
    case SCHEDULE_NOT_ACTIVE = 'schedule_not_active';
    case SUBSCRIPTION_NOT_COLLECTING = 'subscription_not_collecting';
    case SUBSCRIPTION_SET_TO_END = 'subscription_set_to_end';
    case PERIOD_ENDING_SOON = 'period_ending_soon';
    case CHARGE_DAY_NOT_KEPT = 'charge_day_not_kept';
    case LAST_PAYMENT_UNPAID = 'last_payment_unpaid';
    case LAST_PAYMENT_NOT_RECORDED = 'last_payment_not_recorded';
    case PAYMENT_METHOD_NOT_CHARGEABLE = 'payment_method_not_chargeable';
    case PHASE_NOT_MIRRORED = 'phase_not_mirrored';
    case PRICE_NOT_FIXED = 'price_not_fixed';
    case TOTAL_DIFFERS = 'total_differs';
    case TAX_DIFFERS = 'tax_differs';
    case PROVIDER_ITEMS_PENDING = 'provider_items_pending';
    case INVOICE_NOT_ISSUABLE = 'invoice_not_issuable';
    case REFUSED_BY_PROVIDER = 'refused_by_provider';
}
