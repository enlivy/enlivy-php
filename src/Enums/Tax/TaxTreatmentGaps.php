<?php

declare(strict_types=1);

namespace Enlivy\Enums\Tax;

use Enlivy\Enums\Concern\EnumValues;

enum TaxTreatmentGaps: string
{
    use EnumValues;

    case COUNTERPARTY_COUNTRY_UNKNOWN = 'counterparty_country_unknown';
    case REGISTERED_SUPPLIER_WITHOUT_TAX = 'registered_supplier_without_tax';
    case TAX_WITHOUT_ROWS = 'tax_without_rows';
    case SUPPLIER_WITHOUT_VAT_NUMBER = 'supplier_without_vat_number';
    case MIXED_DOCUMENT = 'mixed_document';
    case DOMESTIC_SALE_WITHOUT_TAX = 'domestic_sale_without_tax';
    case CONSUMER_SALE_WITHOUT_TAX = 'consumer_sale_without_tax';
    case CATALOG_GAP = 'catalog_gap';
}
