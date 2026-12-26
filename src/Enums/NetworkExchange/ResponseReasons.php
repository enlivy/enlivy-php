<?php

declare(strict_types=1);

namespace Enlivy\Enums\NetworkExchange;

use Enlivy\Enums\Concern\EnumValues;

enum ResponseReasons: string
{
    use EnumValues;

    case NOT_RECOGNIZED = 'not_recognized';
    case REFERENCES = 'references';
    case LEGAL_DETAILS = 'legal_details';
    case PRICES = 'prices';
    case QUANTITY = 'quantity';
    case ITEMS = 'items';
    case DELIVERY = 'delivery';
    case PAYMENT_TERMS = 'payment_terms';
    case OTHER = 'other';
}
