<?php

declare(strict_types=1);

namespace Enlivy\Enums\Accounting;

use Enlivy\Enums\Concern\EnumValues;

enum LedgerRuns: string
{
    use EnumValues;

    case PROPOSE_ENTRIES = 'propose_entries';
    case PROPOSE_CLOSING_ENTRIES = 'propose_closing_entries';
    case POST_ENTRIES = 'post_entries';
    case FOLLOW_DOCUMENT_CHANGE = 'follow_document_change';
    case PROPOSE_PROFIT_TAX_ADJUSTMENTS = 'propose_profit_tax_adjustments';
    case SYNC_CHART = 'sync_chart';
    case IMPORT_OPENING_BALANCES = 'import_opening_balances';
}
