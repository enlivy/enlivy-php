<?php

declare(strict_types=1);

namespace Enlivy\Enums\Accounting;

use Enlivy\Enums\Concern\EnumValues;

enum OpeningImportStatementKinds: string
{
    use EnumValues;

    case OPEN_ITEMS = 'open_items';
    case ASSETS = 'assets';
    case GOODS = 'goods';
    case VAT_CREDIT = 'vat_credit';
    case TAX_LOSS = 'tax_loss';
}
