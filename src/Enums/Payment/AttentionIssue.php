<?php

declare(strict_types=1);

namespace Enlivy\Enums\Payment;

use Enlivy\Enums\Concern\EnumValues;

enum AttentionIssue: string
{
    use EnumValues;

    case DOUBLE_PAYMENT = 'double_payment';
    case AMOUNT_MISMATCH = 'amount_mismatch';
    case CHECKOUT_NOT_SETTLED = 'checkout_not_settled';
    case PROFORMA_PART_PAID = 'proforma_part_paid';
    case PAYMENT_ON_CANCELLED_PROFORMA = 'payment_on_cancelled_proforma';
    case SUBSCRIPTION_ACTIVE_AFTER_MIGRATION = 'subscription_active_after_migration';
    case CHARGED_BY_PROVIDER_AFTER_MIGRATION = 'charged_by_provider_after_migration';
    case MIGRATION_NOT_FINISHED = 'migration_not_finished';
    case PROVIDER_UNAVAILABLE_AFTER_MIGRATION = 'provider_unavailable_after_migration';
    case BILLING_CYCLES_SKIPPED = 'billing_cycles_skipped';
    case BILLING_STOPPED_PAYMENT_METHOD_REQUIRED = 'billing_stopped_payment_method_required';
    case BILLING_STOPPED_PAYMENT_FAILED = 'billing_stopped_payment_failed';
    case BILLING_STOPPED_PACK_INACTIVE = 'billing_stopped_pack_inactive';
    case BILLING_STOPPED_NO_INVOICE_PREFIX = 'billing_stopped_no_invoice_prefix';
}
