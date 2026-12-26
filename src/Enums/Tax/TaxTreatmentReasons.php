<?php

declare(strict_types=1);

namespace Enlivy\Enums\Tax;

use Enlivy\Enums\Concern\EnumValues;

enum TaxTreatmentReasons: string
{
    use EnumValues;

    case SELLER_NOT_REGISTERED = 'seller_not_registered';
    case DOMESTIC_TAXED = 'domestic_taxed';
    case DOMESTIC_SUPPLIER_NOT_REGISTERED = 'domestic_supplier_not_registered';
    case DOMESTIC_EXEMPT = 'domestic_exempt';
    case EU_ACQUISITION_SERVICES = 'eu_acquisition_services';
    case EU_ACQUISITION_GOODS = 'eu_acquisition_goods';
    case NON_EU_SERVICES = 'non_eu_services';
    case NON_EU_GOODS = 'non_eu_goods';
    case TAXED_WHERE_PERFORMED = 'taxed_where_performed';
    case FOREIGN_TAX_CHARGED = 'foreign_tax_charged';
    case DOMESTIC_SALE = 'domestic_sale';
    case EU_BUSINESS_SALE = 'eu_business_sale';
    case OUTSIDE_SCOPE_SALE = 'outside_scope_sale';
    case EU_CONSUMER_SALE = 'eu_consumer_sale';
}
