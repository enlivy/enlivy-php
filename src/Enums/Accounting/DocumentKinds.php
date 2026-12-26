<?php

declare(strict_types=1);

namespace Enlivy\Enums\Accounting;

use Enlivy\Enums\Concern\EnumValues;

enum DocumentKinds: string
{
    use EnumValues;

    case INVOICE = 'invoice';
    case CREDIT_NOTE = 'credit_note';
    case RECEIPT = 'receipt';
    case BANK_TRANSACTION = 'bank_transaction';
    case CASH_TRANSACTION = 'cash_transaction';
    case PAYSLIP = 'payslip';
    case ACCOUNTING_NOTE = 'accounting_note';
    case ASSET_MOVEMENT = 'asset_movement';
    case CASH_REGISTER_Z_REPORT = 'cash_register_z_report';
    case OTHER = 'other';
}
