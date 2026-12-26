<?php

declare(strict_types=1);

namespace Enlivy\Enums\User;

use Enlivy\Enums\Concern\EnumValues;

enum IdentityDocumentKinds: string
{
    use EnumValues;

    case NATIONAL_IDENTIFIER = 'national_identifier';
    case IDENTITY_CARD = 'identity_card';
    case PASSPORT = 'passport';
}
