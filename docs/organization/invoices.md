# Invoices

Create, send, and manage invoices for your customers.

## Prerequisites

Before creating an invoice, you need:
1. An **OrganizationUser** with a role that has `can_be_invoiced = true` (the receiver)
2. An **invoice prefix**, which numbers it: see [the organization's default](#working-with-invoice-prefixes)
3. Optionally, a **sender** OrganizationUser with `can_be_invoicing = true`
4. Optionally, **tax classes**: [without one a line carries no tax](#tax-on-a-line)

See [Organization Users](users.md) to create customers first.

## Invoice Concepts

### Source & Direction

| Source | Direction | Description |
|--------|-----------|-------------|
| `internal` | `outbound` | An invoice you write in Enlivy for a customer |
| `internal` | `inbound` | An invoice you write in Enlivy in a supplier's name |
| `external` | `outbound` | An invoice you sent from another system |
| `external` | `inbound` | A bill a supplier sent you |

`organization_sender_user_id` names who issued it and `organization_receiver_user_id` who pays it. On an
outbound invoice the customer is the receiver; on a supplier's bill the supplier is the sender.

### Statuses

`status_group` filters a list by several statuses at once (`Enums\Invoice\Statuses`, `Enums\Invoice\StatusGroups`):

| Status | Meaning | `issued` | `unpaid` | `settled` |
|--------|---------|:---:|:---:|:---:|
| `approval_required` | Received from a connected system, waiting for approval | | | |
| `draft` | Not finished | | | |
| `scheduled` | To be sent on a future date | | | |
| `pending` | Issued, waiting for payment | yes | yes | |
| `sent_email` | Sent by email | yes | yes | |
| `sent_physical` | Sent by post | yes | yes | |
| `payment_partial` | Paid in part | yes | yes | |
| `overdue` | Not paid by its due date | yes | yes | |
| `paid` | Paid in full | yes | | yes |
| `solved` | Closed without a payment, by a credit note or a write-off | yes | | yes |
| `cancelled` | Cancelled | | | |

### Invoice Types
- `standard` - Regular invoice
- `reversal` - Credit note, reversing an earlier invoice
- `proforma` - Proforma invoice
- `advance` - Advance invoice

### Payment Methods
- `bank_transfer` - Bank transfer payment
- `stripe_card_payment` - Stripe card payment
- `cash` - Cash payment
- `card_payment`, `paypal` and `paid_by_personal_funds`

### Delivery Methods
- `email` - Send via email
- `delegate` - Somebody else delivers it

## From Draft to Sent

```php
<?php

use Enlivy\EnlivyClient;

$client = new EnlivyClient([
    'api_key' => '1|your_token',
    'organization_id' => 'org_xxx',
]);

// 1. Write it. A draft has no number and no PDF
$invoice = $client->invoices->create([
    'organization_receiver_user_id' => 'org_user_xxx',
    'organization_invoice_prefix_id' => 'org_invpfx_xxx', // without a prefix it is never numbered
    'status' => 'draft',
    'currency' => 'EUR',
    'payment_method' => 'bank_transfer',
    'issued_at' => gmdate('Y-m-d\TH:i:s\Z'), // not filled in for you
    'line_items' => [
        [
            'name_lang_map' => ['en' => 'Consulting Services'],
            'quantity' => 10,
            'price' => 100.00,
            'type' => 'service',
            'organization_tax_class_id' => 'org_tax_class_xxx',
        ],
    ],
]);

// 2. Issue it. Now it takes the next number of its prefix
$invoice = $client->invoices->update($invoice->id, ['status' => 'pending']);
echo $invoice->formatted_number; // INV00042: what the document prints
echo $invoice->number;           // 42

// 3. Read its PDF
file_put_contents("{$invoice->formatted_number}.pdf", $client->invoices->download($invoice->id));

// 4. Send it. The email leaves in the background, and then the status becomes `sent_email`
$client->invoices->email($invoice->id, ['message' => 'Please find your invoice attached.']);
```

| Step | `status` | `number` | `download()` |
|------|----------|----------|--------------|
| Written | `draft`, `scheduled` or `approval_required` | `null` | `404` |
| Issued | `pending` | the next of the prefix | the PDF |
| Emailed | `sent_email`, set by Enlivy | the same | the PDF |

- An invoice created as `pending` with a prefix is numbered at once.
- Issue it before you email it. `email()` takes a draft too, but the customer then receives a document numbered `INV00000`,
  since the number is given after the email has left.
- Do not set `sent_email` yourself: it says the email went out.
- Print `formatted_number`. On a draft it is the prefix and zeros, `INV00000`, which is no number yet. On a
  bill you received, read `number`, as the supplier wrote it.
- `due_at` left out is worked out from `issued_at` by the organization's payment terms.
- Some time after the month it was issued in, an invoice is finalized (`finalized_at`). From then on only its status,
  `paid_at` and tags change. See [Correcting an Invoice](#correcting-an-invoice).
- `issued_at` and the other moments are stated in UTC, or with an offset (`2026-02-05T00:00:00+02:00`). The PDF prints
  the day it is then in the organization's `timezone`, and in the customer's beside it where that differs: near midnight, state
  the offset.

## Creating an Invoice

### Basic Invoice

```php
<?php

use Enlivy\EnlivyClient;

$client = new EnlivyClient([
    'api_key' => '1|your_token',
    'organization_id' => 'org_xxx',
]);

$invoice = $client->invoices->create([
    // Required fields
    'organization_receiver_user_id' => 'org_user_xxx', // Customer ID
    'status' => 'draft',
    'currency' => 'EUR',

    // Numbers it when it is issued
    'organization_invoice_prefix_id' => 'org_invpfx_xxx',

    // Required for internal source invoices
    'payment_method' => 'bank_transfer',

    // Optional: email when left out
    'delivery_method' => 'email',

    // Line items (required for internal source)
    'line_items' => [
        [
            'name_lang_map' => ['en' => 'Web Development Services'],
            'quantity' => 10,
            'price' => 75.00,
            'type' => 'service',
            'organization_tax_class_id' => 'org_tax_class_xxx',
        ],
    ],

    // Optional defaults
    // 'source' => 'internal',     // defaults to internal
    // 'direction' => 'outbound',  // defaults to outbound
    // 'type' => 'standard',       // defaults to standard
]);

echo "Draft created: {$invoice->id}\n";
echo "Total: {$invoice->total} {$invoice->currency}\n";
```

The examples below write drafts too: issue and send each as [above](#from-draft-to-sent).

### Creating It Once

Pass an `idempotencyKey` and a repeated request answers the invoice the first one made:

```php
<?php

use Enlivy\Util\RequestOptions;

$invoice = $client->invoices->create([
    'organization_receiver_user_id' => 'org_user_xxx',
    'organization_invoice_prefix_id' => 'org_invpfx_xxx',
    'status' => 'draft',
    'currency' => 'EUR',
    'payment_method' => 'bank_transfer',
    'line_items' => [
        ['name_lang_map' => ['en' => 'Order 1042'], 'quantity' => 1, 'price' => 75.00, 'type' => 'service'],
    ],
], new RequestOptions(idempotencyKey: 'order-1042'));
```

The same key with another body is a `422`. A key does not expire: see [Retries](../errors.md#retries).

### Tax on a Line

| The line has | Its tax |
|--------------|---------|
| `organization_tax_class_id` | The class's rate for this customer |
| `organization_product_id` | The product's tax class |
| No tax class | None, `tax_total` 0, even when the invoice charges tax |

Nothing is refused and no default class is taken, so send one on every line you charge tax on.
`is_tax_charged` left out follows the organization: with `false` no line carries tax, whatever its class. To ask first
whether a customer is charged tax, see [Taxes](taxes.md).

### Invoice with Multiple Line Items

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

    // Dates
    'issued_at' => '2026-02-05T00:00:00Z',
    'due_at' => '2026-03-05T00:00:00Z',

    // Multiple line items
    'line_items' => [
        [
            'name_lang_map' => ['en' => 'Website Design', 'ro' => 'Design Website'],
            'quantity' => 1,
            'price' => 500.00,
            'discount' => 0,
            'type' => 'service',
            'organization_tax_class_id' => 'org_tax_class_xxx',
            'order' => 1,
        ],
        [
            'name_lang_map' => ['en' => 'Development Hours'],
            'unit_code' => 'HUR',
            'quantity' => 20,
            'price' => 75.00,
            'discount' => 150.00, // an amount off the line, not a percentage
            'type' => 'service',
            'organization_tax_class_id' => 'org_tax_class_xxx',
            'order' => 2,
        ],
        [
            'name_lang_map' => ['en' => 'Hosting (Annual)'],
            'quantity' => 1,
            'price' => 120.00,
            'type' => 'digital',
            'organization_tax_class_id' => 'org_tax_class_xxx',
            'order' => 3,
        ],
    ],

    // Notes (multilingual)
    'note_lang_map' => [
        'en' => 'Thank you for your business!',
        'ro' => 'Va multumim pentru colaborare!',
    ],
]);
```

### Invoice Languages

`locale` and `locale_list` are writable on `create()` and `update()`:

| Field | Meaning |
|---|---|
| `locale` | The invoice's primary language. `null` means the organization's language. |
| `locale_list` | Extra languages the invoice prints in, besides `locale`. Refused when `source` is `external`. |

Once a request sends either field, the keys of every line's `name_lang_map` and of `note_lang_map`
are held to those languages, and each line's `name_lang_map` must carry the primary language. A
request that sends neither validates as before.

```php
$invoice = $client->invoices->create([
    'organization_receiver_user_id' => 'org_user_xxx',
    'organization_invoice_prefix_id' => 'org_invpfx_xxx',
    'status' => 'draft',
    'currency' => 'EUR',
    'payment_method' => 'bank_transfer',
    'locale' => 'en',
    'locale_list' => ['ro'],
    'line_items' => [
        [
            'name_lang_map' => ['en' => 'Website Design', 'ro' => 'Design Website'],
            'quantity' => 1,
            'price' => 500.00,
            'type' => 'service',
        ],
    ],
]);
```

### Line Item with Billing Period

```php
<?php

$invoice = $client->invoices->create([
    'organization_receiver_user_id' => 'org_user_xxx',
    'organization_invoice_prefix_id' => 'org_invpfx_xxx',
    'status' => 'draft',
    'currency' => 'EUR',
    'payment_method' => 'bank_transfer',
    'delivery_method' => 'email',

    'line_items' => [
        [
            'name_lang_map' => ['en' => 'Monthly Subscription'],
            'quantity' => 1,
            'price' => 99.00,
            'type' => 'service',
            'organization_tax_class_id' => 'org_tax_class_xxx',

            // Billing period for subscriptions
            'has_billing_period' => true,
            'billing_period_started_at' => '2026-02-01T00:00:00Z',
            'billing_period_ended_at' => '2026-02-28T00:00:00Z',
        ],
    ],
]);
```

### Line Item with Product Reference

```php
<?php

$invoice = $client->invoices->create([
    'organization_receiver_user_id' => 'org_user_xxx',
    'organization_invoice_prefix_id' => 'org_invpfx_xxx',
    'status' => 'draft',
    'currency' => 'EUR',
    'payment_method' => 'bank_transfer',
    'delivery_method' => 'email',

    'line_items' => [
        [
            // Reference existing product - inherits name, price, tax class
            'organization_product_id' => 'org_prod_xxx',
            'quantity' => 5,
            // Can override price if needed
            // 'price' => 150.00,
        ],
        [
            // Or define inline item
            'name_lang_map' => ['en' => 'Custom Work'],
            'quantity' => 1,
            'price' => 500.00,
            'type' => 'service',
            'organization_tax_class_id' => 'org_tax_class_xxx',
        ],
    ],
]);
```

### Line Item with PEPPOL/E-Invoicing Fields

```php
<?php

$invoice = $client->invoices->create([
    'organization_receiver_user_id' => 'org_user_xxx',
    'organization_invoice_prefix_id' => 'org_invpfx_xxx',
    'status' => 'draft',
    'currency' => 'EUR',
    'payment_method' => 'bank_transfer',
    'delivery_method' => 'email',

    // PEPPOL references
    'peppol_project_reference' => 'PROJECT-2026-001',
    'peppol_purchase_order_reference' => 'PO-12345',
    'peppol_sales_order_reference' => 'SO-67890',

    'line_items' => [
        [
            'name_lang_map' => ['en' => 'Consulting Services'],
            'quantity' => 10,
            'price' => 100.00,
            'type' => 'service',
            'organization_tax_class_id' => 'org_tax_class_xxx',

            // Billing unit, as a UN/ECE code
            'unit_code' => 'HUR',

            // PEPPOL/E-invoicing schema fields
            'invoice_schema_map' => [
                'classification_identifier_cpv' => '72000000', // CPV code
            ],
        ],
    ],
]);
```

### Invoice with Sender Identity

```php
<?php

$invoice = $client->invoices->create([
    // Sender (your company identity on the invoice)
    'organization_sender_user_id' => 'org_user_sender_xxx',

    // Receiver (customer)
    'organization_receiver_user_id' => 'org_user_customer_xxx',
    'organization_invoice_prefix_id' => 'org_invpfx_xxx',

    'status' => 'draft',
    'currency' => 'EUR',
    'source' => 'internal',
    'direction' => 'outbound',
    'payment_method' => 'bank_transfer',
    'delivery_method' => 'email',

    // Bank account for payment details on invoice
    'organization_bank_account_id' => 'org_bankacc_xxx',

    'line_items' => [
        [
            'name_lang_map' => ['en' => 'Consulting Services'],
            'quantity' => 5,
            'price' => 200.00,
            'type' => 'service',
            'organization_tax_class_id' => 'org_tax_class_xxx',
        ],
    ],
]);
```

### Invoice with Custom Identity Override

```php
<?php

$invoice = $client->invoices->create([
    'organization_receiver_user_id' => 'org_user_xxx',
    'organization_invoice_prefix_id' => 'org_invpfx_xxx',
    'status' => 'draft',
    'currency' => 'EUR',
    'payment_method' => 'bank_transfer',
    'delivery_method' => 'email',

    // Override receiver identity on invoice
    'receiver_has_custom_identity' => true,
    'receiver_custom_identity_is_business' => true,
    'receiver_custom_identity_name' => 'Acme Corp International',
    'receiver_custom_identity_organization_type' => 'LLC',

    // Additional receiver info
    'receiver_information' => [
        'registration_number' => '12345678',
    ],
    'receiver_country_code' => 'US',

    'line_items' => [
        [
            'name_lang_map' => ['en' => 'Product'],
            'quantity' => 1,
            'price' => 100.00,
            'type' => 'service',
        ],
    ],
]);
```

### Invoice with an Inline Receiver

Instead of `organization_receiver_user_id`, an invoice may state its receiver in
`organization_receiver_user` (and its sender in `organization_sender_user`). A person's personal
number goes in `national_identifier`, checked by the rules of `country_code`, and is kept on the
contact as its `national_identifier` document (see [Identity Documents](users.md#identity-documents)).
`information` is refused there with `422`; a company takes `organization_type` and
`organization_information` instead.

```php
<?php

$invoice = $client->invoices->create([
    'organization_receiver_user' => [
        'organization_user_role_id' => 'org_userrole_xxx',
        'first_name' => 'Jane',
        'last_name' => 'Example',
        'country_code' => 'RO',
        'national_identifier' => '0000000000000', // placeholder for the person's personal number
    ],
    'organization_invoice_prefix_id' => 'org_invpfx_xxx',
    'status' => 'draft',
    'currency' => 'RON',
    'payment_method' => 'bank_transfer',
    'line_items' => [
        ['name_lang_map' => ['ro' => 'Consultanță'], 'quantity' => 1, 'price' => 500.00, 'type' => 'service'],
    ],
]);
```

### Invoice with a Number of Your Own

Left out, `number` is the next of the prefix. Send it to keep the number of another system. The prefix then goes on
after it:

```php
<?php

$invoice = $client->invoices->create([
    'organization_receiver_user_id' => 'org_user_xxx',
    'organization_invoice_prefix_id' => 'org_invpfx_xxx', // alias INV
    'number' => 1042,
    'status' => 'pending',
    'currency' => 'EUR',
    'payment_method' => 'bank_transfer',
    'issued_at' => '2026-02-05T00:00:00Z',
    'line_items' => [
        [
            'name_lang_map' => ['en' => 'Product'],
            'quantity' => 1,
            'price' => 100.00,
            'type' => 'service',
            'organization_tax_class_id' => 'org_tax_class_xxx',
        ],
    ],
]);

echo "Invoice number: {$invoice->formatted_number}\n"; // INV01042
```

### Invoice with Stripe Payment

```php
<?php

$invoice = $client->invoices->create([
    'organization_receiver_user_id' => 'org_user_xxx',
    'organization_invoice_prefix_id' => 'org_invpfx_xxx',
    'status' => 'draft',
    'currency' => 'EUR',
    'source' => 'internal',
    'direction' => 'outbound',
    'payment_method' => 'stripe_card_payment', // Stripe payment
    'delivery_method' => 'email',

    // A stored payment method of the receiver, to charge (optional)
    'organization_user_payment_method_id' => 'org_userpm_xxx',

    'line_items' => [
        [
            'name_lang_map' => ['en' => 'Subscription'],
            'quantity' => 1,
            'price' => 99.00,
            'type' => 'service',
            'organization_tax_class_id' => 'org_tax_class_xxx',
        ],
    ],
]);
```

### Invoice with Bank Transfer QR Codes

The codes are chosen on the invoice, with `bank_account_payment_qr_types` (`iso_20022`, `ropay`, `sepa`). An
invoice paid by bank transfer takes them:

```php
<?php

$invoice = $client->invoices->create([
    'organization_receiver_user_id' => 'org_user_xxx',
    'organization_invoice_prefix_id' => 'org_invpfx_xxx',
    'organization_bank_account_id' => 'org_bankacc_xxx',
    'status' => 'draft',
    'currency' => 'EUR',
    'payment_method' => 'bank_transfer',
    'bank_account_payment_qr_types' => ['sepa'],
    'delivery_method' => 'email',

    'line_items' => [
        [
            'name_lang_map' => ['en' => 'Product'],
            'quantity' => 1,
            'price' => 100.00,
            'type' => 'service',
        ],
    ],
]);
```

## Listing Invoices

### Basic List

```php
<?php

$invoices = $client->invoices->list();

foreach ($invoices as $invoice) {
    // A bill you received has the supplier's number, and a draft has none
    $number = $invoice->direction === 'inbound' ? $invoice->number : $invoice->formatted_number;
    echo "{$number}: {$invoice->total} {$invoice->currency} ({$invoice->status})\n";
}
```

### With Filters

```php
<?php

// Issued and not yet settled: see Statuses for what each group holds
$unpaid = $client->invoices->list([
    'status_group' => 'unpaid',
]);

// Or the statuses themselves
$drafts = $client->invoices->list([
    'status' => ['draft', 'scheduled'],
]);

// The invoices of one customer
$customerInvoices = $client->invoices->list([
    'organization_receiver_user_id' => 'org_user_xxx',
]);

// The bills of one supplier
$bills = $client->invoices->list([
    'direction' => 'inbound',
    'organization_sender_user_id' => 'org_user_xxx',
]);

// Invoices from date range
$thisMonth = $client->invoices->list([
    'issued_at_from' => '2026-02-01T00:00:00Z',
    'issued_at_to' => '2026-02-28T23:59:59Z',
]);

// Overdue invoices
$overdue = $client->invoices->list([
    'status_group' => 'unpaid',
    'due_at_from' => '2020-01-01T00:00:00Z', // a range takes both ends
    'due_at_to' => gmdate('Y-m-d\TH:i:s\Z'), // due before now
]);

// By type, one or several (Enums\Invoice\Types)
$credits = $client->invoices->list([
    'type' => ['reversal'],
]);
```

### What Is Still Unpaid

```php
<?php

foreach ($client->analytics->unpaidInvoiceTotals() as $row) {
    echo "{$row->currency}: {$row->receivable_open} open in {$row->receivable_open_count} invoices, ";
    echo "{$row->receivable_overdue} overdue\n";
}
```

One row per currency, less what bank payments already cover. Each side, `receivable_` and `payable_`, has
`open`, `open_count`, `overdue`, `overdue_count` and `oldest_overdue_due_at`. The amounts are decimal
strings. It takes no filter.

### With Related Data

```php
<?php

$invoices = $client->invoices->list([
    'status_group' => 'issued',
    'direction' => 'outbound',
    'include' => ['receiver_user', 'sender_user', 'line_items', 'bank_account'],
]);

foreach ($invoices as $invoice) {
    echo "{$invoice->formatted_number} - {$invoice->receiver_user?->data->name}\n";

    foreach ($invoice->line_items->data ?? [] as $item) {
        $name = $item->name_lang_map['en'] ?? array_values(iterator_to_array($item->name_lang_map ?? []))[0] ?? 'Item';
        echo "  - {$name}: {$item->quantity} x {$item->price}\n";
    }
}
```

## Retrieving an Invoice

```php
<?php

$invoice = $client->invoices->retrieve('org_inv_xxx', [
    'include' => ['receiver_user', 'line_items'],
]);

echo "Invoice: {$invoice->formatted_number}\n";
echo "Customer: {$invoice->receiver_user?->data->email}\n";
echo "Status: {$invoice->status}\n";
echo "Sub Total: {$invoice->sub_total} {$invoice->currency}\n";
echo "Tax: {$invoice->tax_total} {$invoice->currency}\n";
echo "Total: {$invoice->total} {$invoice->currency}\n";
```

## Updating an Invoice

```php
<?php

// Update draft invoice
$invoice = $client->invoices->update('org_inv_xxx', [
    'due_at' => '2026-04-01T00:00:00Z',
    'note_lang_map' => [
        'en' => 'Updated payment terms: Net 60',
    ],
]);

// Issue it: it takes its number
$invoice = $client->invoices->update('org_inv_xxx', [
    'status' => 'pending',
    'issued_at' => gmdate('Y-m-d\TH:i:s\Z'),
]);

// Mark as paid
$invoice = $client->invoices->update('org_inv_xxx', [
    'status' => 'paid',
    'paid_at' => gmdate('Y-m-d\TH:i:s\Z'),
]);
```

## Sending an Invoice

### Via Email

```php
<?php

$result = $client->invoices->email('org_inv_xxx', [
    'send_to' => 'customer@example.com', // omit to use the customer's own address
    'message' => 'Please find attached your invoice. Payment is due within 30 days.', // required
    'locale' => 'auto', // or a locale code
    'type' => 'pdf',    // or 'ro_xml'
]);

echo "Email on its way\n"; // a status alone: read the invoice again with retrieve()
```

Issue the invoice first (`['status' => 'pending']`): [a draft is emailed without its number](#from-draft-to-sent). The
call answers before the email leaves, and the status becomes `sent_email` once it has. It is a `409` when the
organization has [no connected email](#is-an-email-account-connected).

### Is an Email Account Connected?

```php
<?php

$organization = $client->organizations->retrieve('org_xxx', ['include' => ['email_sending']]);
$sending = $organization->email_sending;

if (!$sending->connected) {
    echo "Connect an email account in Enlivy first\n";
}
```

| `email_sending` | Meaning |
|-----------------|---------|
| `connected` | Whether the organization can send email |
| `provider` | How it sends, such as `smtp`; null where nothing is connected |
| `from_address` | The address its emails come from |
| `inherited` | True in a sandbox that sends with the live organization's account |

### Via Payment Link

The customer gets the invoice and a link to pay it online, without signing in. The link works for
30 days, or until the invoice is paid. The message is optional; the other keys are those of
`email()`.

```php
<?php

$client->invoices->sendPaymentLink('org_inv_xxx', [
    'message' => 'You can pay this invoice online.',
]);
```

Only an open invoice the organization issued in Enlivy takes a link. The API answers `422` with the
reason for a bill you received, a credit note, an invoice imported from another system, one already
paid, part paid or cancelled, one awaiting approval, one with nothing to pay, or one with no
customer, and `409` when the organization has no connected email.

### Via PEPPOL (E-Invoicing)

```php
<?php

// Send to Romanian ANAF (e-Factura)
$result = $client->invoices->peppolPush('org_inv_xxx', 'anaf');

// Send to other PEPPOL networks
$result = $client->invoices->peppolPush('org_inv_xxx', 'peppol');

// Optionally override the document type (380 = commercial invoice, 381 = credit note)
$result = $client->invoices->peppolPush('org_inv_xxx', 'anaf', [
    'document_type_code' => '381',
]);

// Check the e-invoicing status, with a filing preview when not yet pushed (ANAF only).
// Accepts the same optional document_type_code override as the push.
$status = $client->invoices->peppolStatus('org_inv_xxx', 'anaf');
```

### Answering a Received E-Invoice

Object to an e-invoice through its network while it is open. An objection sent to ANAF cannot be withdrawn.

```php
<?php

use Enlivy\Enums\NetworkExchange\ResponseReasons;
use Enlivy\Enums\NetworkExchange\Responses;

$exchange = $client->invoiceNetworkExchanges->respond('org_inv_pne_xxx', [
    'response' => Responses::OBJECTED->value,
    'response_reason' => ResponseReasons::PRICES->value,
    'response_note' => 'The price agreed was 90 EUR a unit.',
]);

echo $exchange->status; // the network may have refused it: see rejection_reason

// The supplier settled it outside the network
$client->invoiceNetworkExchanges->resolve('org_inv_pne_xxx');
```

List them with `['kind' => …, 'response' => …, 'resolution' => …]`.

## Downloading Invoice PDF

```php
<?php

// Download as PDF: a 404 while the invoice is a draft
$pdf = $client->invoices->download('org_inv_xxx');

// Save to file
file_put_contents('invoice.pdf', $pdf);

// Or stream to browser
header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="invoice.pdf"');
echo $pdf;
```

## Deleting an Invoice

```php
<?php

// Soft delete
$client->invoices->delete('org_inv_xxx'); // answers {"status": "ok"}
```

## Restoring a Deleted Invoice

```php
<?php

$client->invoices->restore('org_inv_xxx'); // a status too: read the record with retrieve()
```

## Tagging Invoices

```php
<?php

// The id of a tag that exists: see tags.md to find or create one. One the record already has is a 422
$client->invoices->addTag('org_inv_xxx', 'org_tag_xxx');

$client->invoices->removeTag('org_inv_xxx', 'org_tag_xxx');
```

See [Tags](tags.md).

## Working with Invoice Prefixes

```php
<?php

// The organization's default. Null when none is chosen
$prefixId = $client->settings->retrieve('default_organization_invoice_prefix_payment_id')->data;

// All of a type
$prefixes = $client->invoicePrefixes->list(['type' => 'standard']);

// Create a new prefix
$prefix = $client->invoicePrefixes->create([
    'name' => 'Standard Invoices',
    'alias' => 'INV', // printed before the number: letters, digits, dashes and underscores
    'type' => 'standard', // standard, proforma, advance, reversal
    'current_number' => 1, // the number the next invoice takes
    'reset_yearly' => false, // true to start again from 1 each year
]);
```

The prefix is of the same type as the invoices it numbers. `create()` takes no default by itself: read it and send it. The
other defaults are `default_organization_invoice_prefix_proforma_id`, `default_organization_invoice_prefix_refund_id`,
`default_organization_receipt_prefix_id` and `default_organization_contract_prefix_id`.

## External Invoices

External invoices are documents made **outside** Enlivy: the bills your suppliers send you, and the
invoices you sent from another system. They differ from internal invoices in several ways:

| | Internal | External |
|---|---|---|
| **Line items** | Required | Not required |
| **Payment method** | Required | Not required |
| **Delivery method** | `email` when left out | Not required |
| **Totals** | Auto-calculated from line items | Manually specified |
| **File attachment** | Not applicable | Optional (PDF, image, document) |

### Record a Supplier's Bill

The supplier issued it, so the supplier is the sender:

```php
<?php

$invoice = $client->invoices->create([
    'organization_sender_user_id' => 'org_user_xxx', // the supplier
    'status' => 'pending',
    'currency' => 'EUR',
    'source' => 'external',   // written outside Enlivy
    'direction' => 'inbound', // received

    // As printed on the bill
    'number' => 'SUPPLIER-2026-123',
    'issued_at' => '2026-01-15T00:00:00Z',
    'due_at' => '2026-02-15T00:00:00Z',

    // Totals, in place of line items
    'sub_total' => 1000.00,
    'tax_total' => 190.00,
    'discount' => 0,
    'total' => 1190.00,

    // Optional: the tax, by tax class
    'taxes' => [
        [
            'organization_tax_class_id' => 'org_tax_class_xxx',
            'organization_tax_rate_id' => 'org_tax_rate_xxx',
            'amount' => 190.00,
        ],
    ],
]);
```

### Attach a File to an External Invoice

File uploads are only supported for **external** invoices (`source = 'external'`).
Enlivy writes the PDF of an internal invoice itself.

Accepted file types: PDF, PNG, JPEG, HEIC, HEIF, DOC, DOCX, TXT.

```php
<?php

// Upload file when creating an external invoice
$invoice = $client->invoices->create([
    'organization_sender_user_id' => 'org_user_xxx', // the supplier
    'status' => 'pending',
    'currency' => 'EUR',
    'source' => 'external',
    'direction' => 'inbound',
    'number' => 'SUPPLIER-2026-456',
    'issued_at' => '2026-03-01T00:00:00Z',
    'due_at' => '2026-04-01T00:00:00Z',
    'sub_total' => 500.00,
    'tax_total' => 95.00,
    'total' => 595.00,

    // Attach the original document
    'file' => new \CURLFile('/path/to/bill.pdf', 'application/pdf', 'bill.pdf'),
]);
```

```php
<?php

// Attach or replace a file on an existing external invoice
$invoice = $client->invoices->update('org_inv_xxx', [
    'file' => new \CURLFile('/path/to/scan.jpg', 'image/jpeg', 'scan.jpg'),
]);
```

## Complete Example: Full Invoicing Workflow

```php
<?php

use Enlivy\Enlivy;
use Enlivy\EnlivyClient;
use Enlivy\Exception\ValidationException;

Enlivy::setApiKey('1|your_token');
Enlivy::setOrganizationId('org_xxx');

$client = new EnlivyClient();

try {
    // 1. Ensure customer exists (see users.md)
    $customerId = 'org_user_customer_xxx';

    // 2. Name the tax class of what you sell: without one a line carries no tax
    $taxClassId = 'org_tax_class_xxx';

    // 3. Create invoice
    $invoice = $client->invoices->create([
        'organization_receiver_user_id' => $customerId,
        'organization_invoice_prefix_id' => 'org_invpfx_xxx', // numbers it when it is issued
        'status' => 'draft',
        'currency' => 'EUR',
        'source' => 'internal',
        'direction' => 'outbound',
        'payment_method' => 'bank_transfer',
        'delivery_method' => 'email',
        'issued_at' => gmdate('Y-m-d\TH:i:s\Z'),
        'due_at' => gmdate('Y-m-d\TH:i:s\Z', strtotime('+30 days')),
        'line_items' => [
            [
                'name_lang_map' => ['en' => 'Monthly Subscription'],
                'quantity' => 1,
                'price' => 99.00,
                'type' => 'service',
                'organization_tax_class_id' => $taxClassId,
            ],
        ],
        'note_lang_map' => [
            'en' => 'Thank you for your business!',
        ],
    ]);

    echo "Draft of {$invoice->total} {$invoice->currency}\n"; // review its lines and totals here

    // 4. Issue it: it takes its number, and its PDF can be read
    $invoice = $client->invoices->update($invoice->id, ['status' => 'pending']);
    $pdf = $client->invoices->download($invoice->id);
    file_put_contents("{$invoice->formatted_number}.pdf", $pdf);

    // 5. Send it: the status becomes sent_email once the email has left
    $client->invoices->email($invoice->id, [
        'message' => 'Please find your invoice attached.',
    ]);

    echo "Invoice {$invoice->formatted_number} is on its way\n";

    // 6. Later: Mark as paid
    // $client->invoices->update($invoice->id, [
    //     'status' => 'paid',
    //     'paid_at' => gmdate('Y-m-d\TH:i:s\Z'),
    // ]);

} catch (ValidationException $e) {
    echo "Validation error: {$e->getMessage()}\n";
    print_r($e->errors());
}
```

## Recording That It Was Paid

A bank line pays an invoice: see [Recording a Bank Transaction](bank-accounts.md#recording-a-bank-transaction). The line
does not change the status, so set it too:

```php
<?php

$client->invoices->update('org_inv_xxx', [
    'status' => 'paid',
    'paid_at' => gmdate('Y-m-d\TH:i:s\Z'),
]);
```

Payment reminders go on until the status says it is paid. This `update()` sends the webhook event `invoice.updated`, not
`invoice.paid`: see [Waiting for a Payment](event-destinations.md#waiting-for-a-payment).

## Charging an Invoice

Charge an invoice off-session against a stored payment method:

```php
use Enlivy\Exception\ApiException;

try {
    $invoice = $client->invoices->charge('org_inv_xxx');
} catch (ApiException $e) {
    // 402: the card was declined or the bank asks the customer to approve. 409: paid already, or a charge is running
    $charge = $e->getBody()['meta']['charge_result'] ?? null;
    echo $charge['error_code'] ?? $e->getMessage();
}
```

A charge that did not go through throws. Its `charge_result` holds `status`, `error_code`, `error_message`,
`provider_reference` and `next_action_url`, [read as here](billing-schedules.md#immediate-first-charge).

Every attempt is recorded in an immutable charge log:

```php
$logs = $client->invoiceChargeLogs->list([
    'organization_invoice_id' => 'org_inv_xxx',
    'status' => 'failed', // in_progress, succeeded, failed, requires_action, already_paid
    'include' => 'payment_method,initiated_by_organization_user',
]);

$log = $client->invoiceChargeLogs->retrieve('org_inv_c_log_xxx');
```

The invoice itself can expose its charge history:

```php
$invoice = $client->invoices->retrieve('org_inv_xxx', [
    'include' => 'charge_logs,latest_charge_log',
]);
```

An invoice Enlivy charges also carries its retry state as scalars, so you can show where a failing
collection stands without walking the logs:

| Field | Description |
|-------|-------------|
| `charge_first_failed_at` | When collection first failed |
| `charge_retry_count` | Attempts made so far |
| `next_charge_retry_at` | When the next automatic attempt is due |
| `charge_retry_exhausted_at` | When the retry ladder ran out; `null` while attempts remain |

These four are present only on invoices Enlivy charges: read them with `??`.

## Payment Reminders

An organization can chase unpaid invoices automatically: a reminder before the due date and others
after it. The cadence lives in the organization's `invoice_payment_reminder` settings group.

### What has already been sent

Reminders are recorded as notification logs, alongside manual and automatic sends:

```php
use Enlivy\Enums\Invoice\NotificationLogTypes;

$sent = $client->invoiceNotificationLogs->list([
    'types' => implode(',', [
        NotificationLogTypes::EMAIL_REMINDER_UPCOMING->value,
        NotificationLogTypes::EMAIL_REMINDER_OVERDUE->value,
    ]),
    'created_at_from' => '2026-07-01T00:00:00Z',
    'organization_invoice_id' => 'org_inv_xxx',
]);
```

Each entry records where the mail actually went: `sent_to` for the recipient and `sent_cc` for the
copied addresses, so a log answers "who received this?" on its own.

```php
foreach ($client->invoiceNotificationLogs->list(['organization_invoice_id' => 'org_inv_xxx']) as $log) {
    $copies = implode(', ', $log->sent_cc ?? []);
    echo "{$log->type} -> {$log->sent_to}" . ($copies !== '' ? " (cc {$copies})" : '') . "\n";
}
```

### What is about to be sent

`invoiceScheduledReminders` projects the reminders still to come. Nothing is stored: rows are
recomputed from the current settings on every read, so they move the moment those settings change,
and they carry no `id`.

```php
$upcoming = $client->invoiceScheduledReminders->list([
    'from' => '2026-08-01T00:00:00Z',
    'to' => '2026-08-31T00:00:00Z',
]);

foreach ($upcoming->getData() as $reminder) {
    echo "{$reminder->scheduled_for}  {$reminder->type}  #{$reminder->sequence}"
        . "  invoice {$reminder->organization_invoice_number}"
        . "  {$reminder->total} {$reminder->currency}"
        . "  -> {$reminder->recipient_email}\n";
}
```

| Field | Notes |
|---|---|
| `organization_invoice_id` / `organization_invoice_number` | The invoice being chased |
| `type` | `email_reminder_upcoming` (before due) or `email_reminder_overdue` |
| `scheduled_for` | The send moment, in UTC: the organization's own morning |
| `sequence` | Which reminder of this type this will be, counting the ones already sent |
| `due_at`, `total`, `currency`, `recipient_email` | Invoice context, so a list needs no second call |

Filters: `from` (defaults to now), `to` (defaults to 30 days out, capped at 366 days from now),
`type`, and `organization_invoice_id`. The response `meta` echoes the window actually walked: read
`meta.to` back rather than assuming the one you asked for was honored.

## Correcting an Invoice

| The invoice is | Do this |
|----------------|---------|
| A draft | `update()` it |
| Issued, never sent to anybody | Set it to `cancelled`, and write a new one |
| Sent, not paid | [Write a credit note](#credit-note-of-an-unpaid-invoice), set the invoice to `solved`, and write a new one if something is still owed |
| Paid | [`refund()`](#refund--issuance) |

Change the content of a draft alone. Enlivy takes an `update()` of an issued invoice until it is finalized, but the
customer keeps the document they were sent: its lines and total then differ from yours, under the same number.

### Credit Note of an Unpaid Invoice

`refund()` takes a paid invoice alone. For any other, write the reversal yourself, with the lines you take back at a
negative price and the status `solved`, as `refund()` does. A credit note left `pending` turns `overdue` after its
`due_at`, as if it were a debt:

```php
<?php

$creditNote = $client->invoices->create([
    'type' => 'reversal',
    'organization_invoice_id' => 'org_inv_xxx', // the invoice it corrects
    'organization_invoice_prefix_id' => 'org_invpfx_xxx', // a prefix of type "reversal"
    'organization_receiver_user_id' => 'org_user_xxx',
    'status' => 'solved', // numbered at once, and nothing to collect
    'currency' => 'EUR',
    'payment_method' => 'bank_transfer',
    'issued_at' => gmdate('Y-m-d\TH:i:s\Z'),
    'line_items' => [
        [
            'name_lang_map' => ['en' => 'Consulting Services'],
            'quantity' => 1,
            'price' => -100.00,
            'type' => 'service',
            'organization_tax_class_id' => 'org_tax_class_xxx',
        ],
    ],
]);

$client->invoices->update('org_inv_xxx', ['status' => 'solved']); // closed without a payment
```

## Refund & Issuance

`refund()` takes a **paid** invoice and answers its credit note. Omit `line_items` for a full refund:

```php
$reversal = $client->invoices->refund('org_inv_xxx');
```

- **A card payment made through Enlivy goes back to the customer's card.** For a bank transfer or cash the call writes the
  credit note alone, and you return the money.
- The credit note comes back issued: numbered, with status `solved`. It is never a draft. The invoice keeps its status.
- A partial refund sent twice refunds twice, until nothing is left on the line, and the call takes no idempotency key. After a
  dropped connection, read the include `reversal_invoices` before you send it again.
- A refusal is a `402` that throws `ApiException`, with the reason in `getBody()['meta']['refund_result']['error_code']`:

| `error_code` | The invoice |
|--------------|-------------|
| `not_paid` | Is not paid: see [Correcting an Invoice](#correcting-an-invoice) |
| `not_issued` | Was never issued |
| `invalid_type` | Is itself a credit note |
| `zero_total`, `nothing_to_refund` | Has nothing to return, or nothing left |
| `refund_prefix_not_configured` | Needs a prefix of type `reversal`: send one, or set the default |
| `non_production_organization` | Is in a sandbox |

Pass `line_items` to refund only part of the invoice. Each row references an original line item
and the quantity to reverse:

```php
$reversal = $client->invoices->refund('org_inv_xxx', [
    'reason' => 'Damaged on delivery',
    'note_lang_map' => ['en' => 'Partial refund for 2 units'],

    // A prefix of type "reversal" for its number: the organization's own default when left out
    'organization_invoice_prefix_id' => 'org_invpfx_xxx',

    // Partial refund - omit for a full refund
    'line_items' => [
        ['organization_invoice_line_item_id' => 'org_invli_xxx', 'quantity' => 2],
    ],
]);
```

Issue a standard invoice from a proforma:

```php
$invoice = $client->invoices->issueInvoice('org_inv_xxx', [
    // A prefix of type "standard" for its number: the organization's own default when left out
    'organization_invoice_prefix_id' => 'org_invpfx_xxx',
]);
```

Issue a receipt for an invoice (returns a `Receipt`):

```php
$receipt = $client->invoices->issueReceipt('org_inv_xxx');

echo "Receipt: {$receipt->receipt_number}\n";
```

A refunded invoice exposes its credit notes through the `reversal_invoices` include, and each
reversal links back to the invoice it refunds through `parent_invoice`:

```php
// The original, with every reversal issued against it
$invoice = $client->invoices->retrieve('org_inv_xxx', ['include' => 'reversal_invoices']);

// A reversal, with the invoice it refunds
$reversal = $client->invoices->retrieve('org_inv_reversal_xxx', ['include' => 'parent_invoice']);
```

## What an Invoice Can Tell

Computed includes, read with one invoice:

| Include | Answers |
|---------|---------|
| `settlement` | [what was paid and what is left](#what-was-paid) |
| `books` | where it stands in the books, and which fields are locked |
| `tax_treatment` | the tax treatment and why |
| `tax_threshold` | whether it crosses a VAT registration threshold |
| `organization_currency_value` | its amounts in your own currency |

`list()` refuses those marked in [Includes](../includes.md#invoicing).

### What Was Paid

`settlement` adds up the bank lines connected to the invoice. It is read as it is, not through `data`:

```php
<?php

$invoice = $client->invoices->retrieve('org_inv_xxx', ['include' => ['settlement']]);

echo "Paid {$invoice->settlement->paid} of {$invoice->settlement->total} {$invoice->settlement->currency}\n";

foreach ($invoice->settlement->parts as $part) {
    echo "  {$part->paid_at}: {$part->amount} {$part->currency} ({$part->organization_bank_transaction_id})\n";
}
```

| Field | Holds |
|-------|-------|
| `currency`, `total` | The invoice's own |
| `paid`, `due` | What its bank lines cover and what is left. Null when a payment in another currency has no rate |
| `covers_in_full` | Whether nothing is left |
| `approximate` | Whether a payment in another currency was converted |
| `paid_at` | The date of the last of its bank lines |
| `parts` | One per bank line: `organization_bank_transaction_id`, `amount`, `currency`, `invoice_currency_amount`, `rate`, `rate_date`, `paid_at` |

A bank line does not change the invoice's `status`: set `paid` yourself, as in
[Recording a Bank Transaction](bank-accounts.md#recording-a-bank-transaction).

## Related

- [Organization Users](users.md) - Create customers
- [Products](products.md) - Manage product catalog
- [Taxes](taxes.md) - Configure tax classes
- [Receipts](receipts.md) - Create receipts for payments
- [Tenant Billing](tenant-billing.md) - Enlivy subscription invoices
- [Tasks](tasks.md) - Link follow-up work to an invoice (`organization_tasks` include)
