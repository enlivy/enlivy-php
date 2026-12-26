<?php

declare(strict_types=1);

namespace Enlivy\Enums\Asset;

use Enlivy\Enums\Concern\EnumValues;

enum AssetDisposalKinds: string
{
    use EnumValues;

    case SOLD = 'sold';
    case SCRAPPED = 'scrapped';
    case LOST = 'lost';
    case STOLEN = 'stolen';
    case DONATED = 'donated';
    case CONSUMED = 'consumed';
    case RETURNED_TO_OWNER = 'returned_to_owner';
    case RETURNED_TO_SUPPLIER = 'returned_to_supplier';
}
