# Billing Packages

Billing packages are reusable templates for creating proposals. They define payment plans, product groups, and optional contract templates that can be offered to prospects and customers.

## Key Concepts

### Structure

```
BillingPackage
    |
    +-- Groups (product groupings)
    |       |
    |       +-- Items (products/services)
    |
    +-- Payment Plans (one_time pricing options)
    |       |
    |       +-- Phases (what is billed when)
    |               |
    |               +-- Line items
    |
    +-- Subscription Terms (subscription cadence variants)
    |       |
    |       +-- Items (per-(term, group item) availability + price)
    |
    +-- Contract Templates (optional contracts)
            |
            +-- Sections (contract content)
```

### Types

Billing packages have a `type` field: `one_time` (priced via **Payment Plans**) or
`subscription` (priced via **Subscription Terms**: one or more cadence variants such as
Monthly / Annual, each with its own frequency, currency, and per-item pricing). Exactly one
subscription term is the default a sell flow falls back to when no specific term is chosen.

`payment_plans` is refused on a `subscription` package; `groups` and `subscription_terms` are required
there and refused on a `one_time` one.

## Creating a Billing Package

```php
<?php

use Enlivy\EnlivyClient;

$client = new EnlivyClient([
    'api_key' => '1|your_token',
    'organization_id' => 'org_xxx',
]);

$package = $client->billingPackages->create([
    'alias' => 'web-design-2026',
    'name_lang_map' => [
        'en' => 'Web Design Package',
        'ro' => 'Pachet Design Web',
    ],
    'description_lang_map' => [
        'en' => 'Complete website design and development package.',
    ],
    'locale' => 'en',
    'locale_list' => ['en', 'ro'],
    'type' => 'one_time',
    'currency' => 'EUR',
    'currency_list' => ['EUR', 'RON'],
    'is_active' => true,

    // Optional: link to a project
    'organization_project_id' => 'org_proj_xxx',

    // Optional: expiration
    'expires_at' => date('Y-m-d', strtotime('+1 year')),

    // Proposal validity (seconds)
    'proposal_valid_for_seconds' => 604800, // 7 days

    // Allowed payment methods
    'allowed_payment_methods' => ['bank_transfer', 'stripe_card_payment'],

    // Which of your bank accounts a proposal built from this package may settle to
    'organization_bank_account_ids' => ['org_bankacc_xxx'],

    // Payment plans: the customer picks one
    'payment_plans' => [
        [
            'name_lang_map' => ['en' => 'Three installments'],
            'currency' => 'EUR',
            'is_active' => true,
            'order' => 1,
            'phases' => [
                [
                    'days_after_anchor' => 0,
                    'frequency' => 'monthly',
                    'max_occurrences' => 3,
                    'due_date_type' => 'custom_days', // immediate, end_of_month or custom_days
                    'due_date_days' => 30,
                    'line_items' => [
                        ['organization_product_id' => 'org_prod_xxx', 'quantity' => 1, 'price' => 1000],
                    ],
                ],
            ],
        ],
        [
            'name_lang_map' => ['en' => 'Paid at once'],
            'description_lang_map' => ['en' => 'Pay upfront with 10% discount'],
            'currency' => 'EUR',
            'is_active' => true,
            'order' => 2,
            'phases' => [
                [
                    'days_after_anchor' => 0,
                    'max_occurrences' => 1,
                    'due_date_type' => 'immediate',
                    'line_items' => [
                        ['organization_product_id' => 'org_prod_xxx', 'quantity' => 1, 'price' => 2700],
                    ],
                ],
            ],
        ],
    ],
]);

echo "Billing package created: {$package->id}\n";
```

A payment plan's `phases` say how it is paid: each phase repeats on its `frequency` up to
`max_occurrences` times. Leave `max_occurrences` out, or null, and the phase bills until the
schedule is cancelled: a lifetime plan, which is priced per payment and never totalled.

```php
$client->billingPackages->create([
    'alias' => 'lifetime-membership',
    'name_lang_map' => ['en' => 'Lifetime membership'],
    'locale' => 'en',
    'locale_list' => ['en'],
    'type' => 'one_time',
    'currency' => 'EUR',
    'currency_list' => ['EUR'],
    'payment_plans' => [
        [
            'name_lang_map' => ['en' => 'Lifetime membership'],
            'currency' => 'EUR',
            'phases' => [
                ['days_after_anchor' => 0, 'frequency' => 'monthly', 'max_occurrences' => null, 'line_items' => [
                    ['organization_product_id' => 'org_prod_xxx', 'quantity' => 1, 'price' => 29],
                ]],
            ],
        ],
    ],
]);
```

## Currencies

A package is quoted in one currency and may transact in several. `currency` is the quote currency and
`currency_list` is every currency it settles in; both are required together, and `currency` must
appear in `currency_list`. Anything in the list beyond `currency` settles by conversion rather than
by a second price ladder. Both are narrowed to the organization's own currency list, the same way the
locale pair is: widen the organization's list first if you need one it does not yet operate in. On
update, a package already carrying a currency the organization has since dropped may keep it.

`exchange_rate_guarantee` decides when the conversion rate stops moving for proposals built from the
package: `invoice` re-quotes at issue time, `acceptance` freezes the figures the customer accepted.

```php
<?php

$client->billingPackages->update('org_bp_xxx', [
    'currency' => 'EUR',
    'currency_list' => ['EUR', 'RON', 'USD'],
    'exchange_rate_guarantee' => 'acceptance',
]);
```

`available_currencies` is returned on read: the currencies the package can actually be transacted in
right now. Values for the guarantee are in `Enlivy\Enums\BillingPackage\ExchangeRateGuarantees`;
see [Settlement Currency](proposals.md#settlement-currency) for how they play out.

## Outcome Mode

`outcome_mode` decides what a proposal built from the package settles into, and therefore whether
money moving ever produces a fiscal document:

| Mode | Settles into | Issues an invoice |
|------|--------------|-------------------|
| `sale` (default) | Revenue | Yes |
| `funding` | Equity or a liability: share subscriptions, convertible loans, capital contributions, grants | No |
| `agreement` | Nothing monetary: NDAs, framework agreements, term sheets | No |

```php
use Enlivy\Enums\BillingPackage\OutcomeMode;

$client->billingPackages->update('org_bp_xxx', [
    'outcome_mode' => OutcomeMode::FUNDING->value,
]);
```

Only `sale` issues fiscal documents. Money arriving against a `funding` package lands on the balance
sheet and sits outside the scope of VAT, so invoicing it would misstate the books: no
document is issued, not even a zero-rated one.

A customer deposit is usually an advance against a future supply, which *is* a taxable event: use
`sale` for it. Reserve `funding` for a genuinely refundable deposit never applied to the price.

The mode carries onto the proposal built from the package and is read-only there.

## Quantity Price Tiers

A line the customer chooses a quantity for can be priced on a ladder rather than a flat unit price.
Set the ladder on a group item, on a payment-plan phase line item, or both:

```php
use Enlivy\Enums\BillingPackage\TierPriceType;

$client->billingPackages->create([
    'alias' => 'training-seats',
    'name_lang_map' => ['en' => 'Training seats'],
    'locale' => 'en',
    'locale_list' => ['en'],
    'type' => 'one_time',
    'currency' => 'EUR',
    'currency_list' => ['EUR'],
    'payment_plans' => [
        [
            'name_lang_map' => ['en' => 'Paid at once'],
            'currency' => 'EUR',
            'phases' => [
                ['days_after_anchor' => 0, 'max_occurrences' => 1, 'line_items' => [
                    [
                        'organization_product_id' => 'org_prod_xxx',
                        'allow_quantity' => true,
                        'quantity_price_tiers' => [
                            'price_type' => TierPriceType::FIXED->value,
                            'tiers' => [
                                ['min_quantity' => 1, 'price' => 100],
                                ['min_quantity' => 10, 'price' => 90],
                                ['min_quantity' => 50, 'price' => 75],
                            ],
                        ],
                    ],
                ]],
            ],
        ],
    ],
]);
```

| `price_type` | Each row carries | Meaning |
|--------------|------------------|---------|
| `fixed` | `price` | The unit price at that quantity, frozen as typed |
| `percent_of_baseline` | `discount_percent` | A discount off the product's catalog price, so the ladder follows the catalog |

Rows must ascend by `min_quantity`, which starts at 1. A row carrying the key the other `price_type`
expects is rejected rather than ignored: a `fixed` ladder may not carry `discount_percent`, and
vice versa. `discount_percent` is capped at 100.

Phase line items additionally declare whether a quantity may be chosen at all:

| Field | Description |
|-------|-------------|
| `allow_quantity` | Whether the customer picks a quantity for this line |
| `min_quantity` | Lowest selectable quantity (at least 1) |
| `max_quantity` | Highest selectable quantity, or `null` for unbounded |
| `quantity_price_tiers` | The ladder above, or `null` for flat pricing |

How the chosen quantities are sent back depends on the package type:

| Package type | Where quantities go |
|--------------|---------------------|
| `one_time` | `line_quantities`: payment-plan phase line items, by id |
| `subscription` | `selected_group_items[].quantity`: group items, alongside the selection itself |

Both are accepted on `proposals->fromBillingPackage()` and on a customer-portal claim. See
[Creating a Proposal from a Billing Package](#creating-a-proposal-from-a-billing-package).

## Subscription Cadence Variants

A `subscription` package carries one or more **subscription terms** (cadence variants), each
priced per group item. A term with no `items` sells every item at its catalog price. To price an item in
a term, create the package, then name the group item the answer gives:

```php
<?php

$package = $client->billingPackages->create([
    'alias' => 'membership-2026',
    'name_lang_map' => ['en' => 'Membership'],
    'locale' => 'en',
    'locale_list' => ['en'],
    'type' => 'subscription',
    'currency' => 'EUR',
    'currency_list' => ['EUR'],
    'is_active' => true,
    'groups' => [
        [
            'name_lang_map' => ['en' => 'Membership'],
            'selection_mode' => 'fixed', // fixed, select_one or select_many
            'items' => [
                ['organization_product_id' => 'org_prod_xxx', 'default_quantity' => 1],
            ],
        ],
    ],
    'subscription_terms' => [
        ['name_lang_map' => ['en' => 'Monthly'], 'primary_currency' => 'EUR', 'frequency' => 'monthly', 'is_default' => true, 'order' => 1],
        ['name_lang_map' => ['en' => 'Annual'], 'primary_currency' => 'EUR', 'frequency' => 'yearly', 'order' => 2],
    ],
]);

$package = $client->billingPackages->retrieve($package->id, ['include' => ['groups', 'subscription_terms']]);

// Price the item in each term: a term left out of the list is removed
$client->billingPackages->update($package->id, [
    'subscription_terms' => [
        [
            'id' => 'org_bp_st_xxx', // Monthly
            'items' => [
                [
                    'organization_billing_package_group_item_id' => 'org_bp_grpi_xxx',
                    'is_available' => true,
                    'prices' => [
                        ['currency' => 'EUR', 'price' => 34, 'discount' => 0],
                    ],
                ],
            ],
        ],
        [
            'id' => 'org_bp_st_yyy', // Annual
            'items' => [
                [
                    'organization_billing_package_group_item_id' => 'org_bp_grpi_xxx',
                    'is_available' => true,
                    'prices' => [
                        ['currency' => 'EUR', 'price' => 340, 'discount' => 0],
                    ],
                ],
            ],
        ],
    ],
]);
```

> **`prices` read vs write shape.** On write, `prices` is a list of `{currency, price,
> discount}` rows (above). On read, a term item's `prices` comes back as a currency-keyed
> map of numbers: `['EUR' => ['price' => 34, 'discount' => 0]]`. A
> currency absent from the map falls back to the product catalog price (or FX from the term's
> `primary_currency`). An item with `is_available => false` is not offered under that cadence.

Frequencies: `weekly`, `biweekly`, `monthly`, `every_3_months`, `every_6_months`, `yearly`.
A term's `status` is `active` (sellable) or `archived` (hidden from public/portal lanes). Leave the
key out rather than sending `null`: the API refuses a null `status`.

## Listing Billing Packages

```php
<?php

// List all active packages
$packages = $client->billingPackages->list([
    'is_active' => true,
    'include' => ['groups', 'payment_plans'],
]);

foreach ($packages as $package) {
    echo "{$package->alias}: " . ($package->name_lang_map['en'] ?? 'Untitled') . "\n";
}

// Filter by project
$projectPackages = $client->billingPackages->list([
    'organization_project_id' => 'org_proj_xxx',
]);

// Only available (active + not expired)
$available = $client->billingPackages->list([
    'only_available' => true,
]);
```

## Retrieving a Billing Package

```php
<?php

$package = $client->billingPackages->retrieve('org_bp_xxx', [
    'include' => ['groups', 'payment_plans', 'contract_templates', 'created_by_user'],
]);

echo "Package: " . ($package->name_lang_map['en'] ?? '') . "\n";
echo "Active: " . ($package->is_active ? 'Yes' : 'No') . "\n";
echo "Available: " . ($package->is_available ? 'Yes' : 'No') . "\n";
```

## Updating a Billing Package

```php
<?php

$package = $client->billingPackages->update('org_bp_xxx', [
    'name_lang_map' => [
        'en' => 'Web Design Package (Updated)',
    ],
    'is_active' => true,
]);
```

## Expiring a Billing Package

Expire a billing package to make it unavailable for new proposals without deleting it:

```php
<?php

$package = $client->billingPackages->expire('org_bp_xxx');

echo "Expired at: {$package->expired_at}\n";
```

## Deleting and Restoring

```php
<?php

// Soft-delete
$client->billingPackages->delete('org_bp_xxx'); // answers {"status": "ok"}

// Restore
$client->billingPackages->restore('org_bp_xxx'); // a status too: read the record with retrieve()
```

## Contract Templates

A billing package can carry contract templates, each built from ordered **sections**. A section's
`content_source` selects what fills it, alongside an accompanying `configuration` object:

| `content_source` | Fills the section with |
|------------------|------------------------|
| `standard` | Free-form authored content |
| `reusable_content` | A shared reusable content block |
| `purchase_items` | The purchased line items |
| `purchase_terms` | The subscription / payment terms |
| `purchase_summary` | A totals summary of the purchase |
| `product_list` | The package's product list |
| `purchased_product_list` | Only the products actually purchased |

Values come from the `Enlivy\Enums\BillingPackage\ContractSectionContentSources` enum.

For the product-list sources, `configuration` narrows which products appear:
`{'mode': 'allow'|'exclude', 'product_ids': [...]}`.

Templates also carry per-party identity blocks: `sender_rawd_lang_map` and
`receiver_rawd_lang_map` (localizable raw party details rendered into the
contract header), writable on `contract_templates[]` alongside the sections.

### Naming a template's parties

By default a template has the sender/receiver pairing every document has always had. Set
`party_selection` to `custom` to declare the cast yourself: a three-way agreement, a witness, a
guarantor:

```php
use Enlivy\Enums\BillingPackage\ContractPartySelections;
use Enlivy\Enums\BillingPackage\ContractPartySources;

$client->billingPackages->update('org_bp_xxx', [
    'contract_templates' => [[
        'id' => 'org_bp_ct_xxx',
        'party_selection' => ContractPartySelections::CUSTOM->value,
        'parties' => [
            [
                'source' => ContractPartySources::SENDER->value,
                'referenced_as_lang_map' => ['en' => 'Provider'],
                'role_lang_map' => ['en' => 'Service provider'],
                'is_signature_required' => true,
                'order' => 0,
            ],
            [
                'source' => ContractPartySources::RECEIVER->value,
                'referenced_as_lang_map' => ['en' => 'Client'],
                'is_signature_required' => true,
                'order' => 1,
            ],
            [
                'source' => ContractPartySources::ASSIGNED->value,
                'organization_user_id' => 'org_user_xxx',
                'referenced_as_lang_map' => ['en' => 'Guarantor'],
                'is_signature_required' => true,
                'order' => 2,
            ],
        ],
    ]],
]);
```

| `source` | Whose identity fills the party |
|----------|-------------------------------|
| `sender` | The issuing organization's own registered identity |
| `receiver` | Whoever the deal is with; the template names the role, not the person |
| `assigned` | A specific organization user, named by `organization_user_id` |
| `stated` | Nobody on file: the row states the identity itself |

Every source fills the same way: a base identity is resolved, then any detail stated on the row wins
over it. So `stated` is simply the case where the source contributes nothing, and any party may
override individual fields (`first_name`, `organization_name`, `contact_email_address`, the
`address_*` block, and a person's `identity_documents`, stated as on a contract party: see
[Identity documents on a party](contracts.md#identity-documents-on-a-party)).

A party row may also declare `identity_requirement`: how completely that party must be described
before a document generated from the template can be issued (`contact`, `identity_document` or
`civil_registry`). The generated contract arrives with the tier already set, which is why the
dependency runs this way and not the other. Rows carry the civil fields themselves too:
`party_citizenship`, `birthdate`, `birthplace`, and `address_country_code` alongside
`address_iso_3166`. See [Party Identity](contracts.md#party-identity).

`organization_user_id` is required for `assigned` and rejected for every other source.
`referenced_as_lang_map` is required on every row: it is the name clauses address the party by, and
the merge-field tag is derived from it per locale (read back as `merge_field_alias_lang_map`).

Leaving `party_selection` at `standard` writes nothing to the party table, so the declared cast only
becomes authoritative once you opt in. Send `_deleted => true` on a row to drop it.

Reading the cast back needs no opt-in: `parties` is a **default include** on a contract template, so
it arrives with the template whenever you retrieve the package with `contract_templates`. It is also
listed as an available include, so it survives an explicit `include` list, but you do not have to
ask for it.

The customer-portal lane deliberately omits it. A template served through
`$portal->billingPackages` carries its `sections` but never its `parties`: the declared cast names
the contacts an organization pins to roles in its own documents, which is authoring state rather than
something a customer browsing the catalog is answered with. Do not expect the key there.

Rules that need the whole merged row (one sending party, one receiving party, a `stated` party
complete enough to be named and invited) are checked on save rather than per field, so a partial
resubmission is judged on what the template will actually hold.

### Previewing a Contract Template

Render a preview of one of the package's contract templates. The optional `locale` must be one of
the package's locales. The result is a rendered `Contract` preview and is not persisted:

```php
<?php

$contract = $client->billingPackages->previewContractTemplate('org_bp_xxx', 'org_bp_ct_xxx', [
    'locale' => 'en',
]);
```

## Creating a Proposal from a Billing Package

Use the proposals service to create a proposal directly from a billing package:

```php
<?php

$proposal = $client->proposals->fromBillingPackage([
    'organization_billing_package_id' => 'org_bp_xxx',
    // one_time packages: pick a payment plan
    'organization_billing_package_payment_plan_id' => 'org_bp_pp_xxx',
    // subscription packages, in its place: a cadence variant (omit = the package default)
    // 'organization_billing_package_subscription_term_id' => 'org_bp_st_xxx',

    // Recipient (choose one)
    'organization_prospect_id' => 'org_pros_xxx',
    // OR: 'organization_receiver_user_id' => 'org_user_xxx',
    // OR: 'recipient_email' => 'client@example.com', 'recipient_name' => 'John Doe',

    // Optional sender
    'organization_sender_user_id' => 'org_user_xxx',

    // Quantities for lines that allow one (see Quantity Price Tiers)
    'line_quantities' => [
        ['id' => 'org_bp_pp_phli_xxx', 'quantity' => 12],
    ],
]);

echo "Proposal created: {$proposal->id}\n";
```

`line_quantities` names payment-plan phase line items by id and is honored only for lines whose
`allow_quantity` is true. Each `quantity` is at least 1, ids must be distinct, and the line must
belong to this organization. Omit a line and it takes its own `min_quantity`.

It applies to **one-time packages only**. A subscription package carries its quantities on
`selected_group_items[].quantity` instead: same idea, different level of the tree, because a
subscription's customer picks group items rather than plan lines. The same keys are accepted on a
customer-portal claim.

## Selling It as a Subscription

[Billing Schedules](billing-schedules.md#creating-a-billing-schedule-from-a-billing-package) says how a subscription package
becomes recurring billing: through a proposal, or directly with `billingSchedules->fromBillingPackage()`.

### Moving a Schedule to Enlivy

See [Billing Schedules](billing-schedules.md#moving-a-schedule-to-enlivy).

## Client Portal: Billing Packages

Customers can browse billing packages through the Client Portal and buy one through a checkout
session:

```php
<?php

use Enlivy\EnlivyPortalClient;

$portal = new EnlivyPortalClient([
    'portal_token' => 'session-uuid-token',
    'organization_id' => 'org_xxx',
]);

// List available packages
$packages = $portal->billingPackages->list();

// View package details
$package = $portal->billingPackages->retrieve('org_bp_xxx');

// Buy one: open a checkout session and hand its token to the browser that runs the checkout
$session = $portal->billingPackages->openCheckoutSession('org_bp_xxx', [
    // subscription packages: the chosen cadence variant (omit = the package default)
    'organization_billing_package_subscription_term_id' => 'org_bp_st_xxx',
    // one_time packages: the chosen payment plan
    // 'organization_billing_package_payment_plan_id' => 'org_bp_pp_xxx',
]);
$clientToken = $session->lastResponse()?->json['meta']['client_token']; // shown once
```

A session created with a permission list needs `checkout` to buy. See
[Checkout Sessions](checkout-sessions.md) for what the session sells and how it settles.

`claim()` takes the same parameters and returns the accepted proposal it creates. It is being
retired in favor of checkout sessions; use it only for a package a checkout session refuses.

## Available Includes

| Include | Description |
|---------|-------------|
| `organization` | Parent organization |
| `project` | Linked project |
| `groups` | Product groups with items |
| `payment_plans` | Available payment plans (one_time) |
| `subscription_terms` | Subscription cadence variants with their per-item pricing |
| `contract_templates` | Attached contract templates |
| `created_by_user` | User who created the package |
| `deleted_by_user` | User who deleted the package |
| `expired_by_user` | User who expired the package |

## Available Filters

| Filter | Type | Description |
|--------|------|-------------|
| `is_active` | bool | Filter by active status |
| `type` | string | `subscription` or `one_time` |
| `name`, `description` | string | Text within either |
| `organization_project_id` | string | Filter by project |
| `only_available` | bool | Only active and non-expired |

## Related

- [Billing Schedules](billing-schedules.md) - Recurring billing, with or without a package
- [Proposals](proposals.md) - Create proposals from billing packages
- [Products](products.md) - Products used in package groups
- [Contracts](contracts.md) - Contract templates in packages
