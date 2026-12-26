<?php

declare(strict_types=1);

namespace Enlivy\Enums\EventTrail;

use Enlivy\Enums\Concern\EnumValues;

enum EventType: string
{
    use EnumValues;

    case CREATED = 'created';
    case UPDATED = 'updated';
    case STATUS_CHANGED = 'status_changed';
    case DELETED = 'deleted';
    case RESTORED = 'restored';
    case FINALIZED = 'finalized';
    case MIGRATED = 'migrated';
    case REVERSED = 'reversed';
    case UNPOSTED = 'unposted';
    case ATTESTED = 'attested';
    case CHARGED = 'charged';
    case CHARGE_FAILED = 'charge_failed';
    case REFUNDED = 'refunded';
    case REFUND_FAILED = 'refund_failed';
    case PAYMENT_METHOD_CHANGED = 'payment_method_changed';
    case CANCELLED = 'cancelled';
    case PAYMENT_GENERATED = 'payment_generated';
    case PRORATED_ADJUSTMENT_GENERATED = 'prorated_adjustment_generated';
    case LINE_ITEM_CHANGED = 'line_item_changed';
    case TAX_BREAKDOWN_CHANGED = 'tax_breakdown_changed';
    case PHASE_CHANGED = 'phase_changed';
    case SCHEDULED_PAYMENT_CHANGED = 'scheduled_payment_changed';
    case JURISDICTION_CHANGED = 'jurisdiction_changed';
    case AGREEMENT_CHANGED = 'agreement_changed';
    case NEEDS_ATTENTION = 'needs_attention';
    case CONNECTION_CHANGED = 'connection_changed';
    case NETWORK_EXCHANGE_CHANGED = 'network_exchange_changed';
    case REVERSAL_CHANGED = 'reversal_changed';
    case REPLACED = 'replaced';
    case FILE_CHANGED = 'file_changed';
    case IDENTITY_DOCUMENT_CHANGED = 'identity_document_changed';
}
