<?php

declare(strict_types=1);

namespace Enlivy\Enums\Asset;

use Enlivy\Enums\Concern\EnumValues;

enum AssetAcknowledgmentMethods: string
{
    use EnumValues;

    case HOLDER_CONFIRMED = 'holder_confirmed';
    case SIGNED_DOCUMENT = 'signed_document';
}
