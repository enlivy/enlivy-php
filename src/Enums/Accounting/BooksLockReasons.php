<?php

declare(strict_types=1);

namespace Enlivy\Enums\Accounting;

use Enlivy\Enums\Concern\EnumValues;

enum BooksLockReasons: string
{
    use EnumValues;

    case ENTRY_POSTED = 'entry_posted';
    case ENTRY_WRITTEN_BY_A_PERSON = 'entry_written_by_a_person';
    case PERIOD_CLOSED = 'period_closed';
    case TAX_FILING_PERIOD_NOT_OPEN = 'tax_filing_period_not_open';
    case SETTLED_IN_BOOKS = 'settled_in_books';
}
