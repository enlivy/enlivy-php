<?php

declare(strict_types=1);

namespace Enlivy\Enums\Engagement;

use Enlivy\Enums\Concern\EnumValues;

enum ListRuleFields: string
{
    use EnumValues;

    case ORGANIZATION_USER_ROLE_ID = 'organization_user_role_id';
    case TAG_IDS = 'tag_ids';
    case ADDRESS_COUNTRY_CODE = 'address_country_code';
    case COUNTRY_CODE = 'country_code';
    case LOCALE = 'locale';
    case CREATED_AT = 'created_at';
}
