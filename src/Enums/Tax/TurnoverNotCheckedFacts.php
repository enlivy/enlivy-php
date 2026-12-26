<?php

declare(strict_types=1);

namespace Enlivy\Enums\Tax;

use Enlivy\Enums\Concern\EnumValues;

enum TurnoverNotCheckedFacts: string
{
    use EnumValues;

    case PLACE_OF_SUPPLY = 'place_of_supply';
    case FIXED_ASSETS = 'fixed_assets';
    case EXEMPT_SUPPLIES = 'exempt_supplies';
    case LINKED_ENTERPRISES = 'linked_enterprises';
    case PARTIAL_PAYMENTS = 'partial_payments';
    case UNREFUNDED_CREDIT_NOTES = 'unrefunded_credit_notes';
    case SUPPLY_KIND = 'supply_kind';
    case PRIOR_YEAR = 'prior_year';
    case SOURCES_CONFLICT = 'sources_conflict';
}
