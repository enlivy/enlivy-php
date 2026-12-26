<?php

declare(strict_types=1);

namespace Enlivy\Enums\Tax;

use Enlivy\Enums\Concern\EnumValues;

enum TaxObligationApplicabilityReasons: string
{
    use EnumValues;

    case SCHEME_HELD = 'scheme_held';
    case SCHEME_NOT_HELD = 'scheme_not_held';
    case ORGANIZATION_TYPE_OBLIGED = 'organization_type_obliged';
    case ORGANIZATION_TYPE_NOT_OBLIGED = 'organization_type_not_obliged';
    case ORGANIZATION_TYPE_NOT_STATED = 'organization_type_not_stated';
    case EVERY_ORGANIZATION = 'every_organization';
}
