# Billing Schedules

A billing schedule bills a customer again and again: a subscription, a retainer, a price paid in parts. Enlivy makes each
cycle's invoice and, where there is a saved card, charges it.

## Creating a Billing Schedule

When no package describes the deal, write the schedule's `phases` yourself. This one bills 300 euros a month from
1 March until you stop it:

```php
<?php

use Enlivy\Enums\BillingSchedule\PhaseFrequency;

$schedule = $client->billingSchedules->create([
    'organization_sender_user_id' => 'org_user_sender', // your own company
    'organization_receiver_user_id' => 'org_user_customer',
    'direction' => 'outbound',
    'status' => 'active',
    'management_type' => 'app_managed', // Enlivy bills it
    'currency' => 'EUR',
    'payment_method' => 'bank_transfer',
    'organization_bank_account_id' => 'org_bankacc_xxx',
    'name_lang_map' => ['en' => 'Monthly support'],
    'phases' => [
        [
            'execute_after' => '2027-03-01',          // the first cycle: midnight UTC of that day
            'frequency' => PhaseFrequency::MONTHLY->value, // left out: billed once
            // 'max_occurrences' => 12,               // left out: until you stop it
            'organization_invoice_prefix_id' => 'org_invpfx_xxx', // without a prefix no invoice is made
            'due_date_type' => 'custom_days',         // immediate, end_of_month or custom_days
            'due_date_days' => 14,
            'line_items' => [
                [
                    'name_lang_map' => ['en' => 'Support'],
                    'type' => 'service',
                    'quantity' => 1,
                    'price' => 300.00,
                    'organization_tax_class_id' => 'org_tax_class_xxx',
                ],
            ],
        ],
    ],
]);

echo "Next invoice: {$schedule->next_payment_create_at}\n";
```

- Enlivy makes each cycle's invoice within the hour. With a first cycle already due, `active` makes the first invoice in
  this same call: read it as in [Immediate first charge](#immediate-first-charge).
- The call takes no idempotency key. To be sure nothing is billed twice after a dropped connection, create it as
  `pending`, and set `active` with `update()`.
- To charge a saved card instead, send `organization_user_payment_method_id` with `payment_method`
  `stripe_card_payment`.
- Read the organization's default prefix from its settings: see
  [Working with Invoice Prefixes](invoices.md#working-with-invoice-prefixes).
- Several phases follow one another by `order`: a setup fee once, then the monthly price.

### Is the Invoice Emailed?

Yes, by itself, to the schedule's customer, when your organization has
[an email account connected](invoices.md#is-an-email-account-connected). `is_email_notifications_active` set to `false`
stops that email and every other of the schedule, reminders of its invoices included. A schedule whose invoices are issued
[on payment](#when-the-invoice-is-issued) emails no unpaid one.

### Changing the Price

Read the schedule, and send the phase and the line back **with their `id`**. Without it each is a new one, billed beside the
old. A line takes its `name_lang_map`, or its `organization_product_id`, every time: read it from the line.

```php
<?php

$schedule = $client->billingSchedules->retrieve('org_bill_sch_xxx', ['include' => ['phases']]);

// A schedule with several phases or lines: pick the one you mean
$phase = $schedule->phases->data[0];
$line = $phase->line_items->data[0];

$client->billingSchedules->update($schedule->id, [
    'phases' => [
        [
            'id' => $phase->id,
            'line_items' => [
                [
                    'id' => $line->id,
                    'name_lang_map' => $line->name_lang_map,
                    'price' => 350.00,
                ],
            ],
        ],
    ],
]);
```

The new price holds from the next cycle; invoices already made keep theirs. Once a phase has billed, its `frequency` and
`order` are fixed and it cannot be removed. `cancel()` [ends the schedule](#pausing-resuming-and-cancelling).

## Creating a Billing Schedule from a Billing Package

A subscription package becomes recurring billing in one of two ways:

- **Via a [proposal](billing-packages.md#creating-a-proposal-from-a-billing-package)**: you quote the customer, they accept and pay, and the
  billing schedule activates on that first payment. To sell on your own page instead, open a
  [Checkout Session](checkout-sessions.md).
- **Directly**: when you already have the customer and their payment method and just
  want to start billing. `billingSchedules->fromBillingPackage()` materializes the
  subscription schedule straight from the package, and can charge the first cycle inline.
  That charge runs without the customer present, so their bank cannot ask them to approve it;
  when they are at the checkout, open a [Checkout Session](checkout-sessions.md) instead.

```php
<?php

$schedule = $client->billingSchedules->fromBillingPackage([
    'organization_billing_package_id' => 'org_bp_xxx',
    // Optional cadence variant (omit = the package default)
    'organization_billing_package_subscription_term_id' => 'org_bp_st_xxx',
    // Optional composition (quantities / add-ons); omit to use the package defaults
    'selected_group_items' => [
        ['id' => 'org_bp_grpi_xxx', 'quantity' => 2],
    ],

    'organization_sender_user_id' => 'org_user_sender',
    'organization_receiver_user_id' => 'org_user_customer',
    'organization_user_payment_method_id' => 'org_userpm_xxx',

    // pending = set up now, activate on the first payment; active = start billing
    'status' => 'active',

    // When the first cycle starts, anchoring the schedule. Omit or null = start now.
    'start_at' => null,
]);

echo "Schedule {$schedule->id} ({$schedule->status})\n";
```

The package owns the composition, so `phases`, `payments`, `direction` and
`management_type` are derived from it and are rejected if you send them.

### Immediate first charge

If the schedule is created `active` and its first cycle is already due (for example
`start_at` is null/now), that cycle is invoiced and charged inline against the receiver's
saved payment method. The created schedule is returned as usual; the charge outcome rides
on the response `meta`, reachable through `lastResponse()`:

```php
<?php

$schedule = $client->billingSchedules->fromBillingPackage([
    'organization_billing_package_id' => 'org_bp_xxx',
    'organization_sender_user_id' => 'org_user_sender',
    'organization_receiver_user_id' => 'org_user_customer',
    'organization_user_payment_method_id' => 'org_userpm_xxx',
    'status' => 'active',
]);

$meta = $schedule->lastResponse()?->json['meta'] ?? [];
$charge = $meta['charge_result'] ?? null;   // null when nothing was billed
$invoiceId = $meta['invoice_id'] ?? null;      // the invoice the first cycle generated

if ($charge !== null && $charge['status'] === 'requires_action') {
    // The customer's bank wants them to approve it. Enlivy has already emailed them this link:
    $approvalLink = $charge['next_action_url'];
}
```

`charge_result` fields:

| Field | Meaning |
|-------|---------|
| `status` | `succeeded` (charged) · `requires_action` (the customer's bank wants them to approve it: see `next_action_url`) · `failed` (declined; the invoice stays open. Enlivy does not try the same card again: set another card on the schedule, `organization_user_payment_method_id`, then call `invoices->charge()`) · `already_paid` |
| `error_code` | Stable machine code (e.g. `card_declined`) to localize on the frontend |
| `error_message` | Raw provider message (audit detail) |
| `provider_reference` | Payment-provider reference for the attempt |
| `next_action_url` | When `status` is `requires_action`: a link to pay the invoice without signing in, already emailed to the customer and reminded on days 3 and 7. Null otherwise |

`charge_result` is `null` when nothing was billed: the schedule isn't `active`, it starts
in the future, or the organization's billing-schedules feature is inactive. A non-card
payment method still generates the invoice (collect it manually) and reports `status`
`failed` with `error_code` `payment_method_not_auto_chargeable`.

While that link is open, an automatic charge waits for the customer and reports `error_code`
`awaiting_customer_action`. A charge you make on purpose with `invoices->charge()` withdraws the
link first.

> The same `meta.charge_result` / `meta.invoice_id` rides on `billingSchedules->create()`
> (raw phases/payments) when a schedule is created `active` and due: read it the same way.

### When the invoice is issued

A schedule chooses when each cycle's invoice gets its number:

```php
use Enlivy\Enums\BillingSchedule\InvoiceIssueTrigger;

$client->billingSchedules->update('org_bill_sch_xxx', [
    'invoice_issue_trigger' => InvoiceIssueTrigger::ON_PAYMENT->value,
]);
```

| Trigger | Behavior |
|---------|-----------|
| `on_generation` | The invoice is issued when the cycle generates it |
| `on_payment` | The invoice is generated but stays unissued until the cycle is actually paid |

Invoice numbers come from a gapless counter allocated the moment an invoice leaves its pre-live
statuses, so `on_generation` burns a number on every cycle including the ones that fail to collect.
Pick `on_payment` where an unused number in the sequence would be a problem.

The field is writable on both `create()` and `update()`, and reads back on the schedule.

> **Package fields are not accepted on `create()`.** The standard create endpoint composes
> explicit `phases`/`payments` only; `organization_billing_package_id`,
> `organization_billing_package_subscription_term_id`, `selected_group_items` and `start_at`
> are rejected there. Use `fromBillingPackage()`.

### Statuses of a Schedule

| Status | Meaning | `status_group` |
|--------|---------|----------------|
| `pending` | Not started yet | none |
| `active` | Bills each cycle | `ongoing` |
| `payment_method_required` | Held: there is no payment method to charge | `ongoing`, `payment_issue` |
| `payment_failed` | Held: three cycles in a row could not be charged. It goes on when an unpaid invoice is paid, or when the customer adds a card. The unpaid invoices are then tried again on the schedule's own card. To use the new one, set it on the schedule as `organization_user_payment_method_id` and call `invoices->charge()` | `ongoing`, `payment_issue` |
| `paused` | Bills nothing until it is resumed | `ongoing` |
| `awaiting_payment` | Held until its last cycle is paid, where its `renewal_policy` is `from_payment_date` | `ongoing` |
| `completed` | Every cycle is billed | `ended` |
| `cancelled` | Ended before its time | `ended` |

```php
$client->billingSchedules->list(['status_group' => 'payment_issue']);
```

### Pausing, Resuming and Cancelling

```php
<?php

$client->billingSchedules->pause('org_bill_sch_xxx');
$client->billingSchedules->resume('org_bill_sch_xxx');

// Ends with the paid period: the schedule keeps its status until cancel_effective_at, then becomes cancelled.
// One that is awaiting_payment ends at once.
$client->billingSchedules->cancel('org_bill_sch_xxx', ['reason' => 'No longer needed']);
```

- `pause()` takes an `active` schedule alone (one already `paused` is answered as it is), and `resume()` a `paused` one. The cycles that fell in the pause are not
  billed: a recurring phase goes on from its next date.
- `cancel()` takes an `active` or a held one, once. A `pending` schedule has nothing to cancel: `delete()` it.
- Anything else is a `409` with [a code of its own](../errors.md#codes-you-will-meet).
- The customer is emailed about a cancellation, unless `is_email_notifications_active` is `false`.

A schedule imported from a payment provider (`management_type` `stripe_hosted`) is charged by that
provider, so all three answer `409` `billing_schedule_managed_by_provider` with the `payment_provider`
in the facts, in the portal too. Change it at the provider, or move the schedule to Enlivy first.
`update()` refuses a changed `management_type`, and a changed `status` while a provider charges.

## Moving a Schedule to Enlivy

`migrate()` ends the provider's subscription with the period already paid and lets Enlivy charge the
card you name from the next cycle on. Preview it first; the preview writes nothing, in Enlivy or at the
provider.

```php
<?php

use Enlivy\Enums\BillingSchedule\MigrationBlockers;
use Enlivy\Exception\ApiException;

$params = ['organization_user_payment_method_id' => 'org_userpm_xxx'];

$preview = $client->billingSchedules->previewMigrate('org_bill_sch_xxx', $params);
echo "{$preview->next_payment_total} {$preview->currency} on {$preview->next_payment_create_at}\n";

if ($preview->blockers === []) {
    try {
        $schedule = $client->billingSchedules->migrate('org_bill_sch_xxx', $params);
    } catch (ApiException $e) {
        if ($e->getRefusalCode() === 'billing_schedule_migration_refused') {
            $blockers = array_map(MigrationBlockers::tryFrom(...), $e->getFacts()['blockers']);
        }
    }
}
```

| Preview field | Meaning |
|---------------|---------|
| `payment_provider` | Who charges the schedule now. Null when Enlivy already does |
| `next_payment_create_at` | When Enlivy makes its first charge: the end of the current period |
| `next_payment_total` | What that charge would be, tax included |
| `last_payment_total` | What was last paid on the subscription |
| `currency` | The currency of both totals |
| `blockers` | What stands in the way. Empty means the schedule can be migrated |

| Blocker | Meaning |
|---------|---------|
| `not_provider_managed` | No payment provider charges the schedule through a subscription Enlivy can read |
| `provider_not_connected` | The organization is a sandbox or is not connected to a provider |
| `schedule_not_active` | The schedule is not active, or is set to end |
| `subscription_not_collecting` | The provider is not charging the subscription automatically |
| `subscription_set_to_end` | The subscription is set to end or change at the provider |
| `period_ending_soon` | The current period ends in less than an hour |
| `charge_day_not_kept` | It is charged on the 29th, 30th or 31st, a day not every month has |
| `last_payment_unpaid` | The last invoice of the subscription is not paid |
| `last_payment_not_recorded` | The last payment is not recorded in Enlivy yet; import the subscription again |
| `payment_method_not_chargeable` | Enlivy cannot charge that payment method |
| `phase_not_mirrored` | The schedule has no active recurring phase with the subscription's interval |
| `price_not_fixed` | A price depends on usage or tiers, or is not a whole amount per unit |
| `total_differs` | Enlivy would charge another amount than the provider |
| `tax_differs` | Enlivy would charge another tax than the provider |
| `provider_items_pending` | The provider still has items to bill or a customer balance to apply |
| `invoice_not_issuable` | Enlivy cannot issue the next invoice |
| `refused_by_provider` | The provider refused to end the subscription |

- The payment method belongs to the schedule's customer; another customer's is a `422`.
- A `503` means the provider did not answer: try again later. A `409` without a code means another
  migration of the same schedule is running.
- The schedule's event trail gets one `migrated` entry with every value before and after.

## Client Portal: Managing a Subscription

Buying a subscription package creates a **billing schedule**. The customer manages it
through the portal:

```php
<?php

use Enlivy\EnlivyPortalClient;

$portal = new EnlivyPortalClient([
    'portal_token' => 'session-uuid-token',
    'organization_id' => 'org_xxx',
]);

// Preview a composition change (quantities / add-ons) before applying: the answer is the
// proration and the next-cycle estimate, not the schedule.
$preview = $portal->billingSchedules->previewReconfigure('org_bill_sch_xxx', [
    'selected_group_items' => [
        ['id' => 'org_bp_grpi_xxx', 'quantity' => 2],
    ],
]);

// Apply the change
$schedule = $portal->billingSchedules->reconfigure('org_bill_sch_xxx', [
    'selected_group_items' => [
        ['id' => 'org_bp_grpi_xxx', 'quantity' => 2],
    ],
]);

$portal->billingSchedules->pause('org_bill_sch_xxx');
$portal->billingSchedules->resume('org_bill_sch_xxx');
$portal->billingSchedules->cancel('org_bill_sch_xxx', ['reason' => 'No longer needed']);
$portal->billingSchedules->changePaymentMethod('org_bill_sch_xxx', [
    'organization_user_payment_method_id' => 'org_userpm_xxx',
]);
```

The schedule's `customer_can_reconfigure` / `customer_can_pause` / `customer_can_cancel` flags
indicate which self-service actions are available. Portal reconfigure changes the package
composition (quantities / add-ons) within the current cadence; switching to a different cadence
variant is an admin operation (`$client->billingSchedules->reconfigure(...)` with an
`organization_billing_package_subscription_term_id`).

## Related

- [Billing Packages](billing-packages.md) - Templates a schedule is made from
- [Checkout Sessions](checkout-sessions.md) - Sell one on your own page
- [Invoices](invoices.md) - What each cycle makes
