<?php

declare(strict_types=1);

namespace Enlivy\Enums\Tax;

use Enlivy\Enums\Concern\EnumValues;

enum ReturnLineSources: string
{
    use EnumValues;

    case TAX_EVENTS = 'tax_events';
    case COMPUTED = 'computed';
    case STATED = 'stated';
    case CORRECTION = 'correction';
    case DOCUMENTS = 'documents';
}
