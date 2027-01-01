# Tenant Billing

Tenant billing is the system through which **Enlivy charges a customer organization** for its
Enlivy subscription: Feature Packs and Capacity Add-ons. This is distinct from the
organization's *own* invoicing of *its* customers.

## Key Concepts

| Resource | Purpose |
|----------|---------|
| `tenantBilling` | Catalog, current state, terms, usage, preview & apply changes |
| `tenantBillingTrial` | 30-day trial activation and mid-trial pack toggles |
| `tenantBillingPaymentMethods` | Cards used to pay the Enlivy subscription |
| `tenantBillingInvoices` | Read/download the Enlivy-issued subscription invoices |

## Reading State & Catalog

```php
<?php

use Enlivy\EnlivyClient;

$client = new EnlivyClient([
    'api_key' => '1|your_token',
    'organization_id' => 'org_xxx',
]);

// What can be purchased (packs, add-ons, prices, caps)
$catalog = $client->tenantBilling->catalog();

// Current subscription state (active packs/addons, trial, cycle)
$state = $client->tenantBilling->state();

// Subscription terms / Enlivy tax structure
$terms = $client->tenantBilling->terms();

// Metered usage vs granted caps
$usage = $client->tenantBilling->usage();
```

## Previewing & Applying Changes

`preview` returns the price/proration impact without committing; `apply` commits it.

```php
$change = [
    'billing_cycle' => 'yearly',
    'changes' => [
        ['type' => 'purchase_pack', 'pack_slug' => 'invoicing'],
        ['type' => 'set_addon_quantity', 'addon_slug' => 'helpdesk_seats', 'quantity' => 2],
    ],
];

$preview = $client->tenantBilling->preview($change);
$result  = $client->tenantBilling->apply($change);
```

Tasks are free for every organization: neither a change nor a trial toggle accepts the `tasks` pack.

## Trial

An organization has one trial, of 30 days. The first call starts it, and may only add packs. It needs a saved card:
a payment method below, or it is a 422.

```php
$client->tenantBillingTrial->applyChangeSet([
    'changes' => [
        ['type' => 'add', 'pack_slug' => 'helpdesk'],
        ['type' => 'add', 'pack_slug' => 'reports'],
    ],
]);
```

While it runs, add and drop packs in the same way. The end date does not move:

```php
$client->tenantBillingTrial->applyChangeSet([
    'changes' => [
        ['type' => 'drop', 'pack_slug' => 'reports'],
    ],
]);
```

## Payment Methods (Enlivy subscription)

These belong to Enlivy SRL's mirror user, not the tenant organization's own users.

```php
// Begin collecting a new card off-session
$intent = $client->tenantBillingPaymentMethods->setupIntent();

$methods = $client->tenantBillingPaymentMethods->list();
$method  = $client->tenantBillingPaymentMethods->retrieve('org_userpm_xxx');

$client->tenantBillingPaymentMethods->setAsDefault('org_userpm_xxx');
$client->tenantBillingPaymentMethods->delete('org_userpm_xxx');
$client->tenantBillingPaymentMethods->restore('org_userpm_xxx');
```

Available includes: `organization_user`, `stripe_data`, `created_by_user`, `deleted_by_user`.

## Subscription Invoices

```php
$invoices = $client->tenantBillingInvoices->list();
$invoice  = $client->tenantBillingInvoices->retrieve('org_inv_xxx', [
    'include' => 'line_items,taxes,latest_charge_log',
]);

$pdf = $client->tenantBillingInvoices->download('org_inv_xxx');
file_put_contents('enlivy-subscription-invoice.pdf', $pdf);
```

Available includes: `receiver_user`, `receiver_user_address`, `line_items`, `receipts`, `party_locales`,
`taxes`, `charge_logs`, `latest_charge_log`, `reversal_invoices`, `parent_invoice`.

### Retrying a failed charge

When collection on a subscription invoice fails, Enlivy retries on a fixed ladder before giving up. You can also trigger an attempt yourself, for instance after fixing the card, rather than waiting for the next scheduled retry:

```php
use Enlivy\Exception\ApiException;

try {
    $invoice = $client->tenantBillingInvoices->charge('org_inv_xxx');
    $meta = $invoice->lastResponse()?->json['meta'] ?? [];
} catch (ApiException $e) {
    $meta = $e->getBody()['meta'] ?? [];
}

$result = $meta['charge_result'] ?? null;
```

A charge that did not go through is an `ApiException`: 402 when it failed or your bank asks you to approve it, 409 when the invoice is already paid or a charge is running. The outcome is in `charge_result` either way. When your bank wants you to approve the payment, the meta also carries `payment` (`client_secret`, `stripe_publishable_key`, `amount` in minor units, `currency`, and `stripe_account_id`, always null), for confirming it with Stripe.js where you are. `charge_result.next_action_url` is the fallback when it is absent. An API-charged invoice also carries the retry state directly:

| Field | Description |
|-------|-------------|
| `charge_first_failed_at` | When collection first failed |
| `charge_retry_count` | Attempts made so far |
| `next_charge_retry_at` | When the next automatic attempt is due |
| `charge_retry_exhausted_at` | When the ladder ran out; `null` while retries remain |

These four appear only on invoices Enlivy charges. The total number of attempts on the ladder is published as `tenant_billing.charge_retry_attempts_total` on the frontend bootstrap payload.

## Who the subscription is billed to

By default the Enlivy subscription is billed to the operating organization. You can override that, for example to bill a parent entity, without changing the organization itself:

```php
$identity = $client->tenantBilling->billingIdentity();

if (! $identity->is_custom) {
    echo "Billed to the operating organization\n";
}

// The identity actually in force, override or not
print_r($identity->effective);
```

```php
$client->tenantBilling->updateBillingIdentity([
    'custom_identity_name'             => 'Parent Holding SRL',
    'custom_identity_country_code'     => 'RO',
    'custom_identity_address_line_1'   => 'Str. Exemplu 1',
    'custom_identity_address_city'     => 'Cluj-Napoca',
    'custom_identity_address_iso_3166' => 'RO-CJ',
    'custom_identity_address_zip_code' => '400001',
    'custom_identity_email_address'    => 'billing@parent.example',
]);
```

Sending `custom_identity_name => null` clears the override and returns billing to the operating organization. Whenever a name is present, the country code, address line, city, subdivision and zip code must come with it: a half-stated identity is rejected rather than stored.

`effective` always resolves to whoever is actually billed, so read it rather than branching on `is_custom` yourself.

## Related

- [Invoices](invoices.md): invoice charging and charge logs
- [Users](users.md): organization-user payment methods and bank accounts
