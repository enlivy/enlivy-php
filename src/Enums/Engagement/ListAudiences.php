<?php

declare(strict_types=1);

namespace Enlivy\Enums\Engagement;

use Enlivy\Enums\Concern\EnumValues;

enum ListAudiences: string
{
    use EnumValues;

    case ORGANIZATION_USERS = 'organization_users';
    case PROSPECTS = 'prospects';
}
