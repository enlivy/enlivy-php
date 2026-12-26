<?php

declare(strict_types=1);

namespace Enlivy\Enums\Accounting;

use Enlivy\Enums\Concern\EnumValues;

enum EntrySkipReasons: string
{
    use EnumValues;

    case NO_EXCHANGE_RATE = 'no_exchange_rate';
    case SETTLED_AMOUNT_UNKNOWN = 'settled_amount_unknown';
    case SETTLED_DOCUMENT_WITHOUT_ENTRY = 'settled_document_without_entry';
    case NO_ACCOUNT = 'no_account';
    case UNBALANCED = 'unbalanced';
    case CASH_ACCOUNTING_NOT_COVERED = 'cash_accounting_not_covered';
    case DEFERRED_VAT_WITHOUT_PAYMENT_LINE = 'deferred_vat_without_payment_line';
    case TAX_WITHOUT_TAX_EVENTS = 'tax_without_tax_events';
    case DATED_BEFORE_BOOKS_START = 'dated_before_books_start';
    case DATED_BEFORE_TAKEOVER = 'dated_before_takeover';
    case DATED_BEFORE_FIRST_PERIOD = 'dated_before_first_period';
    case PARTNER_UNKNOWN = 'partner_unknown';
    case DOCUMENT_CHANGED = 'document_changed';
    case PAYSLIP_LINE_WITHOUT_ROLE = 'payslip_line_without_role';
    case PAYSLIP_DOES_NOT_RECONCILE = 'payslip_does_not_reconcile';
    case PAYSLIP_PERIOD_UNKNOWN = 'payslip_period_unknown';
    case TAX_OBLIGATION_UNKNOWN = 'tax_obligation_unknown';
    case TAX_PAYMENT_NOT_SPLIT = 'tax_payment_not_split';
    case ASSET_VALUES_DIFFER_FROM_LINE = 'asset_values_differ_from_line';
    case ASSET_LINE_NOT_IN_TAX_EVENTS = 'asset_line_not_in_tax_events';
    case GOODS_COST_NOT_WRITTEN = 'goods_cost_not_written';
    case GOODS_VALUES_DIFFER_FROM_BILL = 'goods_values_differ_from_bill';
}
