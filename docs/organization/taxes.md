# Taxes

Configure tax classes, rates, and types for tax calculation on invoices, and,
with the compliance engine, track a tax subledger, jurisdiction registrations,
and filing periods. Supports EU VAT, location-based rates, and PEPPOL
e-invoicing compliance.

## Key Concepts

### Tax hierarchy

```
Tax Type (e.g. "VAT", "Sales Tax")
    |
Tax Class (e.g. "Standard", "Reduced", "Zero"; carries a tax category)
    |
Tax Rate (e.g. 21% with specific rules and locations)
```

### Compliance engine

On top of configuration, the SDK exposes the tax-compliance surface:

- **Tax registrations**: how you are registered in each country/subdivision
  (VAT, OSS/IOSS, small-business schemes).
- **Tax events**: the tax subledger: one row per tax-relevant supply, input or
  output, feeding the filing figures.
- **Tax filing periods**: per-jurisdiction periods with computed vs declared
  figures, plus the payments recorded against them.
- **Tax monitors**: registration/nexus threshold snapshots.

### EU VAT support

A tax rate carries the [EU VAT class](#eu-vat-classes) an e-invoice states (`S`, `AE`, `E` and others), a VAT
exemption with its VATEX code, and the customers it is for: business or not, with an EU VAT number or not.

## Tax Classes

Tax classes group tax rates and carry a product tax category used to pick the
right rate per jurisdiction.

### Create Tax Class

```php
<?php

use Enlivy\EnlivyClient;
use Enlivy\Enums\Tax\ProductTaxCategories;

$client = new EnlivyClient([
    'api_key' => '1|your_token',
    'organization_id' => 'org_xxx',
]);

$taxClass = $client->taxClasses->create([
    'name_lang_map' => [
        'en' => 'Standard Rate',
        'ro' => 'Cota Standard',
    ],
    'description_lang_map' => [
        'en' => 'Standard VAT rate for most goods and services',
    ],

    // Display name shown on documents (optional; localizable)
    'display_name_lang_map' => [
        'en' => 'VAT',
    ],

    // Product tax category: drives jurisdiction rate selection (optional)
    'tax_category' => ProductTaxCategories::GENERAL_SERVICES->value,
]);

echo "Created tax class: {$taxClass->id}\n";
```

### Finding the Tax Class to Use

An organization has no default class, so choose one once and keep its `id` in your configuration. The list holds your own
classes and the ones Enlivy gives every organization, named by what you sell: "General services", "General physical
goods". It takes no filter on the category, so read the `tax_category` of each:

```php
<?php

use Enlivy\Enums\Tax\ProductTaxCategories;

$services = null;
foreach ($client->taxClasses->list(['retired' => false])->autoPagingIterator() as $taxClass) {
    if ($taxClass->tax_category === ProductTaxCategories::GENERAL_SERVICES->value) {
        $services = $taxClass;
        break;
    }
}

echo $services?->id;
```

### List / Retrieve Tax Classes

```php
<?php

$taxClasses = $client->taxClasses->list([
    'include' => ['tax_rates_overview'],
]);

foreach ($taxClasses as $tc) {
    $name = $tc->name_lang_map['en'] ?? array_values(iterator_to_array($tc->name_lang_map ?? []))[0] ?? 'Unnamed';
    echo "- {$name} ({$tc->tax_category})\n";
}

$taxClass = $client->taxClasses->retrieve('org_tax_class_xxx', [
    'include' => ['organization'],
]);
```

`retrieve()` resolves any id the list handed out, including the platform-wide defaults the
organization has not overridden, so a row taken from `list()` can always be read back. The same
holds for `taxRates->retrieve()`. Update and delete still resolve only within the organization, so
a platform row can be read but not edited through them.

## Tax Rates

Tax rates define the percentage applied, with support for conditions and
locations. Names and display names are localizable.

### Create Basic Tax Rate

```php
<?php

$taxRate = $client->taxRates->create([
    'organization_tax_class_id' => 'org_tax_class_xxx',
    'name' => 'Standard VAT 21%',
    'rate' => 21.00,

    // Whether EU VAT rules apply to this rate
    'has_eu_vat_properties' => true,

    // Calculation flags
    'is_compound' => false,  // Calculated on subtotal + other taxes
    'is_inclusive' => false, // Whether prices already include this tax

    // Display name on documents (optional; use display_name_lang_map to localize)
    'display_name' => 'VAT',
]);

echo "Created tax rate: {$taxRate->id}\n";
```

### Create Tax Rate with EU VAT Properties

```php
<?php

$taxRate = $client->taxRates->create([
    'organization_tax_class_id' => 'org_tax_class_xxx',
    'name_lang_map' => ['en' => 'Standard VAT'],
    'rate' => 21.00,

    'has_eu_vat_properties' => true,
    'eu_vat_class' => 'S', // Enums\Tax\EuVatClasses, a reduced rate too

    // Who it is for. Leave one out, or send null, and it is for both
    'is_business_entity' => false,   // customers who are not a business
    'is_eu_vat_registered' => false, // customers with no EU VAT number

    'is_compound' => false,
    'is_inclusive' => false,

    // Of two rates that fit, the one with the higher priority is taken
    'priority' => 10,
]);
```

### Create VAT Exempt Rate

```php
<?php

$exemptRate = $client->taxRates->create([
    'organization_tax_class_id' => 'org_tax_class_xxx',
    'name' => 'Export outside the EU',
    'rate' => 0.00,

    'has_eu_vat_properties' => true,
    'eu_vat_class' => 'G',
    'is_vat_exempt' => true,

    // Required when is_vat_exempt is true
    'vatex_code' => 'VATEX-EU-G', // Enums\Tax\PeppolVatexCodes

    'is_compound' => false,
    'is_inclusive' => false,
]);
```

### Create Tax Rate with Locations

For location-specific rates (e.g. state/regional taxes), set `has_locations`
and pass a `locations` collection. Each location is an upsert keyed on `id`
(omit `id` to create, include it to update, add `_deleted => true` to remove). On `create()` a location
takes no `id`.

```php
<?php

$taxRate = $client->taxRates->create([
    'organization_tax_class_id' => 'org_tax_class_xxx',
    'name' => 'EU Standard VAT',
    'rate' => 21.00,

    'has_eu_vat_properties' => true,
    'eu_vat_class' => 'S',
    'is_compound' => false,
    'is_inclusive' => false,
    'has_locations' => true,

    'locations' => [
        ['country_code' => 'RO', 'zip_code' => null],
        ['country_code' => 'DE', 'zip_code' => null],
        ['country_code' => 'FR', 'zip_code' => null],
    ],
]);
```

### List / Retrieve Tax Rates

```php
<?php

$taxRates = $client->taxRates->list([
    'include' => ['organization_tax_class', 'locations'],
    'organization_tax_class_id' => 'org_tax_class_xxx', // filter
]);

foreach ($taxRates as $rate) {
    echo "{$rate->name}: {$rate->rate}%\n";

    if ($rate->has_locations && !empty($rate->locations->data)) {
        foreach ($rate->locations->data as $location) {
            echo "  - {$location->country_code}\n";
        }
    }
}
```

## Tax Types

Tax types categorize different kinds of taxes (VAT, sales tax, etc.).

```php
<?php

$taxType = $client->taxTypes->create([
    'alias' => 'vat', // Unique identifier within organization
    'name_lang_map' => ['en' => 'VAT', 'ro' => 'TVA'],
    'note_lang_map' => ['en' => 'Value Added Tax'],
    'is_active' => true,
]);
```

## Tax Filing Jurisdictions

For businesses operating in multiple tax jurisdictions.

```php
<?php

$jurisdiction = $client->taxFilingJurisdictions->create([
    'jurisdiction_code' => 'RO',       // Unique code (max 10 chars)
    'jurisdiction_name' => 'Romania',  // Unique name
    'note_lang_map' => ['en' => 'Romanian tax authority - ANAF'],
    'is_active' => true,
]);
```

## Tax Registrations

Where and how the organization is registered for tax. `suggested()` returns
system-derived registration suggestions from the organization profile and
transaction footprint (raw suggestion rows, not persisted records).

```php
<?php

use Enlivy\Enums\Tax\RegistrationSchemes;
use Enlivy\Enums\Tax\FilingFrequencies;
use Enlivy\Enums\Tax\TaxFamilies;

$registration = $client->taxRegistrations->create([
    'country_code' => 'RO',
    'tax_family' => TaxFamilies::VAT->value, // defaults to vat when omitted
    'scheme' => RegistrationSchemes::VAT_REGISTERED->value,
    'registration_number' => 'RO12345678',
    'filing_frequency' => FilingFrequencies::MONTHLY->value,
    'effective_from' => '2026-01-01',

    // Optional
    'subdivision_iso_3166' => null,
    'exemption_vatex_code' => null,
    'exemption_reason_lang_map' => null,
]);

// Filter by country / scheme
$registrations = $client->taxRegistrations->list([
    'country_code' => 'RO',
    'scheme' => RegistrationSchemes::VAT_REGISTERED->value,
]);

// System-suggested registrations
$suggested = $client->taxRegistrations->suggested();
```

### Registration windows may not overlap

A registration timeline is a sequence of windows, retired by setting `effective_to` rather than by
deleting the row. Two windows for the same `country_code` and `tax_family` covering the same day are
rejected with a 422: whether the seller was VAT-registered on a given date has to have one answer,
and that answer reaches `is_tax_charged` and the exemption code on issued documents.

```php
use Enlivy\Enums\Tax\RegistrationSchemes;
use Enlivy\Enums\Tax\TaxFamilies;

// Close the current window before opening the next one
$client->taxRegistrations->update('org_tax_reg_xxx', ['effective_to' => '2026-06-30']);
$client->taxRegistrations->create([
    'country_code' => 'RO',
    'tax_family' => TaxFamilies::VAT->value,
    'scheme' => RegistrationSchemes::VAT_REGISTERED->value,
    'registration_number' => 'RO12345678',
    'effective_from' => '2026-07-01',
]);
```

An open-ended window (`effective_to => null`) covers every day from its start, so it collides with
anything later until you close it. An edit that leaves the window and its country/family alone is
never blocked by this rule, so an already-tangled timeline can still be corrected.

A registration belongs to one tax family, and a scheme only means something inside its own:
`vat_registered` on a payroll row is a 422. `vat` covers the VAT/OSS/IOSS schemes; `income_tax`
covers `micro_enterprise`, `profit_tax` and `self_employed_income`; `payroll` covers `employer`.
Declaring an income-tax or payroll standing is what makes its filing periods appear, where the
[organization tracks its filing](#tax-filing-periods). `tax_family` defaults to `vat`.

## Tax Events (subledger)

Each tax event is one tax-relevant supply (input or output). Amounts are signed
decimals in major currency units.

```php
<?php

use Enlivy\Enums\Tax\TaxEventDirections;
use Enlivy\Enums\Tax\TaxEventSourceTypes;
use Enlivy\Enums\Tax\TaxEventSupplyTypes;

$event = $client->taxEvents->create([
    'direction' => TaxEventDirections::OUTPUT->value,
    'source_type' => TaxEventSourceTypes::MANUAL->value, // create-only
    'tax_point_date' => '2026-07-15',
    'base_amount' => 1000.00,
    'tax_amount' => 210.00,

    // Optional context
    'country_code' => 'RO',
    'category' => 'S',                 // EU VAT class
    'rate' => 21.00,
    'currency' => 'RON',
    'supply_type' => TaxEventSupplyTypes::SERVICES->value,
    'is_reverse_charge' => false,
    'counterparty_name' => 'Acme SRL',
    'counterparty_country_code' => 'RO',
    'counterparty_vat_number' => 'RO87654321',
]);

// Filter events
$events = $client->taxEvents->list([
    'direction' => TaxEventDirections::OUTPUT->value,
    'organization_tax_filing_period_id' => 'org_tax_f_per_xxx',
    'tax_point_date_from' => '2026-07-01',
    'tax_point_date_to' => '2026-07-31',
    'include' => ['tax_filing_period', 'tax_type'],
]);
```

`source_type` is set only at creation. Events, like the other tax records,
support soft delete and `restore()`.

### Documents from before

`extract()` gives the documents of a span the tax treatment and the tax events they miss. It is a dry run
unless you send `apply`, which also needs the ability `invoices.manage`. A call writes 200 documents and
examines 1,000 at most, always from the span's first day, so ask for one month at a time:

```php
<?php

$month = ['date_from' => '2026-01-01', 'date_to' => '2026-01-31'];

$found = $client->taxEvents->extract($month); // what it would do, by outcome

$done = $client->taxEvents->extract($month + ['apply' => true]);
echo "{$done->document_count} read, {$done->remaining} not reached\n";
```

## Tax Filing Periods

Per-jurisdiction filing periods. Reading them needs no pack; every write on a period, its payments and its
return files, the preview included, needs the Accounting pack (`402` `tenant_feature_required` without it).

An organization starts tracking its filing in the dashboard, or with
`$client->settings->update('tax_assurance_mode', ['value' => 'tracked'])`, which needs the pack too. Enlivy then opens its periods itself, from its tax
registrations, and the new ones each night: list them before you create one, since a second period of the same days,
jurisdiction and tax type is refused with `422`. Where the return carries a credit, the next open period follows it until
you state `credit_applied_from_previous` yourself.

Enlivy computes the figures from the subledger;
`acceptComputed()` adopts them as the declared figures (only while the period is
open), and `returnView()` returns the mapped tax-return box figures.

```php
<?php

use Enlivy\Enums\Tax\FilingPeriodStatuses;

$period = $client->taxFilingPeriods->create([
    'organization_tax_filing_jurisdiction_id' => 'org_tax_f_jur_xxx',
    'organization_tax_type_id' => 'org_tax_type_xxx',
    'period_start' => '2026-07-01',
    'period_end' => '2026-07-31',

    // Optional declared figures (else computed)
    'currency' => 'RON',
    'status' => FilingPeriodStatuses::OPEN->value,
]);

$period = $client->taxFilingPeriods->retrieve('org_tax_f_per_xxx', [
    'include' => ['payments', 'tax_registration', 'tax_type'],
]);

// Adopt the server-computed figures as declared
$period = $client->taxFilingPeriods->acceptComputed('org_tax_f_per_xxx');

// The mapped return-box figures (raw payload; pass return_key to pick a return)
$boxes = $client->taxFilingPeriods->returnView('org_tax_f_per_xxx');

// Filter
$periods = $client->taxFilingPeriods->list([
    'status' => FilingPeriodStatuses::OPEN->value,
    'organization_tax_filing_jurisdiction_id' => 'org_tax_f_jur_xxx',
    'period_start_from' => '2026-01-01',
    'period_start_to' => '2026-12-31',
    'is_liability_cleared' => false,
]);
```

### Return Files

Where Enlivy writes the return for a country, preview it, confirm what nobody stated, then write the file the
tax authority takes. A person signs and submits it: Enlivy never files.

```php
<?php

$id = 'org_tax_f_per_xxx';

$asked = $client->taxFilingPeriods->returnFileInputs($id); // who signs, the bank account of a refund, …
$inputs = [];                                              // your answers, by input

$preview = $client->taxFilingPeriods->previewReturnFile($id, ['inputs' => $inputs]);
echo $preview->state; // Tax\ReturnPreviewStates: ready, unconfirmed, incomplete, refused

// refused: fix each finding first, writing would answer 409 return_file_refused
print_r($preview->findings);

// incomplete: documents of the period have no tax on it yet, listed in the preview

if ($preview->state === 'unconfirmed') {
    $client->taxFilingPeriods->confirmReturnFile($id, [
        'inputs' => $inputs,
        'content_hash' => $preview->unstated->content_hash,
    ]);
}

$written = $client->taxFilingPeriods->writeReturnFile($id, ['inputs' => $inputs]);
```

`salesJournal()` and `purchaseJournal()` list the documents the return reads.

Every file stays in `taxReturnFiles`, those written elsewhere too:

```php
<?php

// An XML states its return, country and days itself. For a PDF send them.
$file = $client->taxReturnFiles->create([
    'file' => new \CURLFile('/path/to/d300.xml', 'application/xml', 'd300.xml'),
]);

// It was filed on this day
$client->taxReturnFiles->createFiling($file->id, [
    'status' => 'filed',
    'filed_on' => '2026-08-25',
    'authority_reference' => '1050234117',
]);

// What changed in the records since a file Enlivy wrote was filed, and one correction a changed line
$changes = $client->taxReturnFiles->changes('org_tax_rfile_written');
$client->taxReturnFiles->proposeChanges('org_tax_rfile_written');
$client->taxReturnCorrections->approve('org_tax_rcorr_xxx', ['reason' => 'Bill received late']);
```

Recording the filing moves its period to `filed`, and `accepted` to `submitted`. Its figures are then fixed (`422`) until the
filing is retracted. An approved correction is stated by the next return.

### Check a Return

Set a return beside what Enlivy works out for it today, the documents it lists and the other returns it must
agree with. It writes nothing and needs no pack. A file made elsewhere is compared the same way once it is
uploaded.

```php
<?php

$one = $client->taxFilingPeriods->reconciliations('org_tax_f_per_xxx');

// Every return that starts in a span, 12 months at most
$year = $client->taxFilings->reconciliations([
    'period_start_from' => '2026-01-01',
    'period_start_to' => '2026-12-31',
]);

foreach ($year->returns as $return) {
    foreach ($return['reconciliations'] as $check) {
        // Tax\ReturnReconciliationStates: agrees, differs, not_compared
        echo "{$return['return_key']} {$return['period_start']}: {$check['state']}\n";

        if (($check['tax_payable']['state'] ?? null) === 'differs') {
            echo "  tax to pay differs by {$check['tax_payable']['difference']}\n";
        }
    }
}
```

`tax_payable` says whether the tax to pay itself changes, `tax_payable_difference` what one document changes
of it, and `filing_due_date` when the return is due. `inconsistencies` lists what the files contradict in
themselves (`Tax\ReturnInconsistencies`); it is null for a caller who may not view invoices.

`$client->taxFilings->coverage()` answers what Enlivy does for each return of the country, and
`$client->frontend->taxCoverage('DE')` the same for any country.

### Filing Period Payments

Payments are nested under a filing period: every method takes the filing-period
id first.

```php
<?php

use Enlivy\Enums\Tax\FilingPeriodPaymentTypes;

$payment = $client->taxFilingPeriodPayments->create('org_tax_f_per_xxx', [
    'payment_type' => FilingPeriodPaymentTypes::PAYMENT->value,
    'payment_date' => '2026-08-25',
    'amount' => 190.00,
    'currency' => 'RON',

    // When payment_method is bank_transfer, a bank account is required
    'payment_method' => 'bank_transfer',
    'organization_bank_account_id' => 'org_bankacc_xxx',
]);

$payments = $client->taxFilingPeriodPayments->list('org_tax_f_per_xxx', [
    'status' => 'cleared',
    'payment_date_from' => '2026-08-01',
    'payment_date_to' => '2026-08-31',
]);

$client->taxFilingPeriodPayments->delete('org_tax_f_per_xxx', $payment->id);
```

## Will Tax Be Charged?

Determine up front whether a sale to a given recipient will carry tax, useful when
building a quote or a checkout. Pass an existing recipient by id, or describe one ad-hoc:

```php
<?php

// By recipient
$result = $client->misc->determineIsTaxCharged([
    'organization_receiver_user_id' => 'org_user_xxx',
]);

// Or described: without a recipient, `country_code` and `is_business_entity` are required
$result = $client->misc->determineIsTaxCharged([
    'country_code' => 'DE',
    'is_business_entity' => true,
    'is_eu_vat_registered' => true,
]);

$result->is_tax_charged;   // bool
$result->reason;           // Tax\TaxApplicabilityReasons value, e.g. eu_reverse_charge
$result->needs_attention;  // bool: the seller's setup may need review (e.g. not registered)
```

`reason` explains the outcome: `domestic`, `eu_reverse_charge`, `eu_consumer`,
`eu_business_without_vat_id`, `outside_scope` or `seller_not_registered` (see
[enums](../enums.md)).

## Which Tax Treatment?

`determineTaxTreatment()` answers the treatment a document would take before you save it, and the include
`tax_treatment` the one an invoice or bill has. A person states or confirms it with `updateTaxTreatment()`:

```php
<?php

$treatment = $client->misc->determineTaxTreatment([
    'direction' => 'inbound',
    'organization_user_id' => 'org_user_xxx',
    'tax_total' => 0,
]);

$bill = $client->invoices->retrieve('org_inv_xxx', ['include' => ['tax_treatment']]);
$client->invoices->updateTaxTreatment('org_inv_xxx', ['confirm' => true]);
```

## Tax Monitors

A snapshot of registration/nexus threshold monitors for the organization (raw
payload).

```php
<?php

$monitors = $client->misc->taxMonitors();
```

## Using Tax Classes in Invoices

A line with no tax class carries no tax, and nothing says so but `tax_total`: see
[Tax on a Line](invoices.md#tax-on-a-line).

```php
<?php

$invoice = $client->invoices->create([
    'organization_receiver_user_id' => 'org_user_xxx',
    'organization_invoice_prefix_id' => 'org_invpfx_xxx',
    'status' => 'draft',
    'currency' => 'EUR',
    'source' => 'internal',
    'direction' => 'outbound',
    'payment_method' => 'bank_transfer',
    'delivery_method' => 'email',
    'line_items' => [
        [
            'name_lang_map' => ['en' => 'Consulting'],
            'quantity' => 10,
            'price' => 100.00,
            'type' => 'service',
            'organization_tax_class_id' => 'org_tax_class_xxx',
        ],
    ],
]);

echo "Subtotal: {$invoice->sub_total}\n";
echo "Tax: {$invoice->tax_total}\n";
echo "Total: {$invoice->total}\n";
```

## Field Reference

### Tax Class Fields

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| `name_lang_map` | object | Yes | Name by language |
| `description_lang_map` | object | No | Description by language |
| `display_name` / `display_name_lang_map` | string / object | No | Display name on documents |
| `tax_category` | string | No | Product tax category (`Enums\Tax\ProductTaxCategories`) |

### Tax Rate Fields

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| `organization_tax_class_id` | string | Yes | Tax class ID |
| `name` / `name_lang_map` | string / object | Yes | Rate name |
| `rate` | numeric | Yes | Tax rate percentage |
| `has_eu_vat_properties` | boolean | Yes | Whether EU VAT rules apply |
| `is_compound` | boolean | Yes | Calculated on subtotal + other taxes |
| `is_inclusive` | boolean | Yes | Prices include this tax |
| `display_name` / `display_name_lang_map` | string / object | No | Display name on invoices |
| `eu_vat_class` | string | No | See [EU VAT Classes](#eu-vat-classes) |
| `is_vat_exempt` | boolean | No | VAT exempt supply |
| `vatex_code` | string | No* | PEPPOL VATEX code (*required if is_vat_exempt) |
| `is_business_entity` | boolean | No | `true` businesses, `false` consumers, `null` both |
| `is_eu_vat_registered` | boolean | No | `true` with an EU VAT number, `false` without, `null` both |
| `has_locations` | boolean | No | Has location-specific rules |
| `locations` | array | No | Location rules (`country_code`, `iso_3166`, `zip_code`) |
| `priority` | integer | No | The higher one is taken first |

`seller_country_code`, `retired_at`, `stripe_tax_rate_id` and the
`auto_imported_*` fields are returned on the resource but are system-managed.

### Tax Registration Fields

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| `country_code` | string | Yes | Country of registration |
| `scheme` | string | Yes | Registration scheme (`Enums\Tax\RegistrationSchemes`), valid for the `tax_family` |
| `tax_family` | string | No | `vat` (default), `sales_tax`, `income_tax` or `payroll` |
| `effective_from` | date | Yes | Effective start date |
| `subdivision_iso_3166` | string | No | Subdivision code |
| `registration_number` | string | No | Registration/VAT number |
| `filing_frequency` | string | No | `Enums\Tax\FilingFrequencies` |
| `effective_to` | date | No | Effective end date |
| `cash_accounting_from` / `cash_accounting_to` | date | No | Cash-accounting window |
| `exemption_vatex_code` | string | No | PEPPOL VATEX code |
| `exemption_reason_lang_map` | object | No | Exemption reason by language |

### Tax Event Fields

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| `direction` | string | Yes | `output` or `input` |
| `source_type` | string | Yes* | Source type (*create-only) |
| `tax_point_date` | date | Yes | Tax point date |
| `base_amount` | numeric | Yes | Net base amount (signed, major units) |
| `tax_amount` | numeric | Yes | Tax amount (signed, major units) |
| `country_code`, `scheme`, `regime`, `category`, `rate`, `currency` | mixed | No | Tax context |
| `is_reverse_charge`, `supply_type`, `deduction_rate`, `transaction_count` | mixed | No | Supply attributes |
| `counterparty_*` | mixed | No | Counterparty name / country / subdivision / VAT number / flags |

### Tax Filing Period Fields

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| `organization_tax_filing_jurisdiction_id` | string | Yes | Jurisdiction ID |
| `organization_tax_type_id` | string | Yes | Tax type ID |
| `period_start` / `period_end` | date | Yes | Period bounds |
| `tax_collectible`, `tax_paid_input`, `tax_withheld`, `adjustments`, `credit_applied_from_previous` | numeric | No | Declared figures |
| `filing_due_date`, `payment_due_date`, `currency`, `status` | mixed | No | Filing metadata |

### Tax Filing Period Payment Fields

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| `payment_type` | string | Yes | `Enums\Tax\FilingPeriodPaymentTypes` |
| `payment_date` | date | Yes | Payment date |
| `amount` | numeric | Yes | Amount (major units) |
| `payment_method` | string | No | Payment method |
| `organization_bank_account_id` | string | No* | Bank account (*required for bank transfers) |
| `organization_bank_transaction_id` | string | No | Linked bank transaction |
| `currency`, `reference`, `status` | mixed | No | Payment metadata |

### EU VAT Classes

| Value | Description |
|-------|-------------|
| `S` | A rate is charged: standard or reduced |
| `Z` | Zero rated |
| `E` | Exempt |
| `AE` | Reverse charge |
| `K` | Intra-community supply |
| `G` | Export outside the EU |
| `O` | Outside the scope of VAT |
| `L`, `M` | Canary Islands; Ceuta and Melilla |
| `B` | Split payment, Italy |

### Common VATEX Codes

| Code | Description |
|------|-------------|
| `VATEX-EU-AE` | Reverse charge |
| `VATEX-EU-G` | Export outside the EU |
| `VATEX-EU-IC` | Intra-community supply |
| `VATEX-EU-O` | Not subject to VAT |

## Related

- [Products](products.md): assign tax classes to products
- [Invoices](invoices.md): tax calculation on invoices
- [Accounting](accounting.md): the books a return is written from
- [Enums](../enums.md): the full set of tax enums
