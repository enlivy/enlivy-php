<?php

declare(strict_types=1);

namespace Enlivy\Enums\Accounting;

use Enlivy\Enums\Concern\EnumValues;

enum BookDocumentGroups: string
{
    use EnumValues;

    case JOURNALS = 'journals';
    case LEDGERS = 'ledgers';
    case PARTNERS = 'partners';
    case INVENTORY = 'inventory';
    case STATEMENTS = 'statements';
}
