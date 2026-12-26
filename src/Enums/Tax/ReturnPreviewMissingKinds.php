<?php

declare(strict_types=1);

namespace Enlivy\Enums\Tax;

use Enlivy\Enums\Concern\EnumValues;

enum ReturnPreviewMissingKinds: string
{
    use EnumValues;

    case ISSUED_WITHOUT_TAX_EVENT = 'issued_without_tax_event';
    case TAX_EVENTS_PENDING = 'tax_events_pending';
    case NOT_ISSUED = 'not_issued';
    case NOT_ISSUED_UNDATED = 'not_issued_undated';
    case ARRIVED_AFTER_FILING = 'arrived_after_filing';
    case NOT_CONVERTED = 'not_converted';
}
