<?php

declare(strict_types=1);

namespace Enlivy\Enums\Tax;

use Enlivy\Enums\Concern\EnumValues;

enum TaxRateApplicabilityConditions: string
{
    use EnumValues;

    case WITHOUT_OSS_REGISTRATION = 'without_oss_registration';
}
