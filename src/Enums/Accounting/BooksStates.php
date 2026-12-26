<?php

declare(strict_types=1);

namespace Enlivy\Enums\Accounting;

use Enlivy\Enums\Concern\EnumValues;

enum BooksStates: string
{
    use EnumValues;

    case NONE = 'none';
    case PROPOSED = 'proposed';
    case POSTED = 'posted';
    case CLOSED = 'closed';
}
