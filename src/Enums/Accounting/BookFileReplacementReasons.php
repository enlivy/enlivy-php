<?php

declare(strict_types=1);

namespace Enlivy\Enums\Accounting;

use Enlivy\Enums\Concern\EnumValues;

enum BookFileReplacementReasons: string
{
    use EnumValues;

    case MADE_AGAIN = 'made_again';
    case SIGNED_COPY_UPLOADED = 'signed_copy_uploaded';
}
