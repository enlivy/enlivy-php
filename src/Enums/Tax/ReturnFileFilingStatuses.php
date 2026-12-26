<?php

declare(strict_types=1);

namespace Enlivy\Enums\Tax;

use Enlivy\Enums\Concern\EnumValues;

enum ReturnFileFilingStatuses: string
{
    use EnumValues;

    case FILED = 'filed';
    case ACCEPTED = 'accepted';
    case REJECTED = 'rejected';
    case RETRACTION = 'retraction';
}
