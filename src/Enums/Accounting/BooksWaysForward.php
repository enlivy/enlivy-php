<?php

declare(strict_types=1);

namespace Enlivy\Enums\Accounting;

use Enlivy\Enums\Concern\EnumValues;

enum BooksWaysForward: string
{
    use EnumValues;

    case UNPOST_ENTRY = 'unpost_entry';
    case DELETE_ENTRY = 'delete_entry';
    case ISSUE_CREDIT_NOTE = 'issue_credit_note';
    case ISSUE_REVERSAL_INVOICE = 'issue_reversal_invoice';
    case ISSUE_REVERSAL_RECEIPT = 'issue_reversal_receipt';
    case WRITE_CORRECTING_ENTRY = 'write_correcting_entry';
    case REOPEN_TAX_FILING_PERIOD = 'reopen_tax_filing_period';
    case UNPOST_PAYMENT_ENTRY = 'unpost_payment_entry';
}
