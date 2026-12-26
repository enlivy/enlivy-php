<?php

declare(strict_types=1);

namespace Enlivy\Enums\Engagement;

use Enlivy\Enums\Concern\EnumValues;

enum EnrollmentStatuses: string
{
    use EnumValues;

    case ACTIVE = 'active';
    case COMPLETED = 'completed';
    case EXITED = 'exited';
    case SKIPPED = 'skipped';
}
