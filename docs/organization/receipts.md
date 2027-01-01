# Receipts

Create and manage receipts for payments received or made. Receipts can be linked to invoices and contracts.

## Key Concepts

### Direction

| Direction | Description |
|-----------|-------------|
| `outbound` | You received the money: the payer is the receiver (`organization_receiver_user_id`) |
| `inbound` | You paid the money: whoever you paid is the sender (`organization_sender_user_id`) |

### Status

Receipts use the same status values as invoices:

| Status | Description |
|--------|-------------|
| `pending` | Waiting for payment (default) |
| `paid` | Paid |
| `payment_partial` | Paid in part |
| `cancelled` | Cancelled |
| `draft`, `scheduled`, `approval_required`, `sent_email`, `sent_physical`, `overdue`, `solved` | As on an [invoice](invoices.md#statuses) |

## Creating Receipts

### Basic Receipt

```php
<?php

use Enlivy\EnlivyClient;

$client = new EnlivyClient([
    'api_key' => '1|your_token',
    'organization_id' => 'org_xxx',
]);

$receipt = $client->receipts->create([
    // Required fields
    'organization_bank_account_id' => 'org_bankacc_xxx',
    'organization_receiver_user_id' => 'org_user_xxx',
    'currency' => 'EUR',
    'sub_total' => 420.17,
    'tax_total' => 79.83,
    'total' => 500.00,
    'is_tax_charged' => true,

    // Receipt number (required if no prefix)
    'receipt_number' => 'RCP-2026-0001',

    // Optional
    'direction' => 'outbound', // outbound (receiving) or inbound (paying)
    'issued_at' => '2026-02-05T00:00:00Z',
]);

echo "Receipt created: {$receipt->receipt_number}\n";
```

### Receipt with Auto-Numbering

Use a prefix for automatic receipt number generation:

```php
<?php

$receipt = $client->receipts->create([
    'organization_bank_account_id' => 'org_bankacc_xxx',
    'organization_receiver_user_id' => 'org_user_xxx',
    'organization_receipt_prefix_id' => 'org_rctpfx_xxx', // Auto-generates number
    'currency' => 'EUR',
    'sub_total' => 1260.50,
    'tax_total' => 239.50,
    'total' => 1500.00,
    'is_tax_charged' => true,
    'issued_at' => '2026-02-05T00:00:00Z',
]);

echo "Receipt: {$receipt->receipt_number}\n"; // e.g., "RCP-2026-0001"
```

### Receipt Linked to Invoice

```php
<?php

$receipt = $client->receipts->create([
    'organization_bank_account_id' => 'org_bankacc_xxx',
    'organization_receiver_user_id' => 'org_user_xxx',
    'organization_invoice_id' => 'org_inv_xxx', // Link to invoice
    'receipt_number' => 'RCP-2026-0002',
    'currency' => 'EUR',
    'sub_total' => 1000.00,
    'tax_total' => 190.00,
    'total' => 1190.00,
    'is_tax_charged' => true,
    'direction' => 'outbound',
    'issued_at' => '2026-02-05T00:00:00Z',
    'paid_at' => '2026-02-05T00:00:00Z', // Mark as paid
    'status' => 'paid',
]);
```

### Receipt Linked to Contract

```php
<?php

$receipt = $client->receipts->create([
    'organization_bank_account_id' => 'org_bankacc_xxx',
    'organization_receiver_user_id' => 'org_user_xxx',
    'organization_contract_id' => 'org_cont_xxx', // Link to contract
    'receipt_number' => 'RCP-2026-0003',
    'currency' => 'EUR',
    'sub_total' => 5000.00,
    'tax_total' => 950.00,
    'total' => 5950.00,
    'is_tax_charged' => true,
    'direction' => 'outbound',
    'issued_at' => '2026-02-05T00:00:00Z',
]);
```

### Receipt with Tax Details

Include detailed tax breakdown:

```php
<?php

$receipt = $client->receipts->create([
    'organization_bank_account_id' => 'org_bankacc_xxx',
    'organization_receiver_user_id' => 'org_user_xxx',
    'receipt_number' => 'RCP-2026-0004',
    'currency' => 'EUR',
    'sub_total' => 1000.00,
    'tax_total' => 190.00,
    'total' => 1190.00,
    'is_tax_charged' => true,
    'direction' => 'outbound',
    'issued_at' => '2026-02-05T00:00:00Z',

    // Tax breakdown
    'taxes' => [
        [
            'organization_tax_class_id' => 'org_tax_class_xxx',
            'organization_tax_rate_id' => 'org_tax_rate_xxx',
            'amount' => 190.00,
        ],
    ],
]);
```

### Receipt for a Payment You Made

```php
<?php

$receipt = $client->receipts->create([
    'organization_bank_account_id' => 'org_bankacc_xxx',
    'organization_sender_user_id' => 'org_user_xxx', // whoever you paid
    'receipt_number' => 'RCP-2026-0005',
    'currency' => 'EUR',
    'sub_total' => 2500.00,
    'tax_total' => 0.00,
    'total' => 2500.00,
    'is_tax_charged' => false,
    'direction' => 'inbound',
    'issued_at' => '2026-02-05T00:00:00Z',
]);
```

### Cash Receipt

Money you took in cash goes on a bank account of the type `cash`, in the currency of the receipt:

```php
<?php

// Once: the cash desk
$cash = $client->bankAccounts->create([
    'name' => 'Cash desk',
    'type' => 'cash',
    'currency' => 'EUR',
]);

$receipt = $client->receipts->create([
    'organization_bank_account_id' => $cash->id,
    'organization_invoice_id' => 'org_inv_xxx', // the invoice it pays
    'organization_receiver_user_id' => 'org_user_xxx',
    'organization_receipt_prefix_id' => 'org_rctpfx_xxx',
    'direction' => 'outbound',
    'status' => 'paid',
    'currency' => 'EUR',
    'sub_total' => 100.00,
    'tax_total' => 19.00,
    'total' => 119.00,
    'is_tax_charged' => true,
    'issued_at' => '2026-02-05T10:00:00Z',
    'paid_at' => '2026-02-05T10:00:00Z',
]);

echo "Receipt: {$receipt->receipt_number}\n";
```

A paid receipt on a cash account writes its line on that account itself, tied to the invoice. Do not record a bank
transaction for it too. The line does not change the invoice's status: reminders go on until you
[set it to `paid`](invoices.md#recording-that-it-was-paid).

For the whole invoice in one call, with the amounts taken from it, use `invoices->issueReceipt()`. It needs a default
receipt prefix, and answers the same receipt when it is called again:

```php
<?php

$receipt = $client->invoices->issueReceipt('org_inv_xxx', [
    'organization_bank_account_id' => 'org_bankacc_xxx', // the cash desk
]);
```

### Receipt with Discount

```php
<?php

$receipt = $client->receipts->create([
    'organization_bank_account_id' => 'org_bankacc_xxx',
    'organization_receiver_user_id' => 'org_user_xxx',
    'receipt_number' => 'RCP-2026-0006',
    'currency' => 'EUR',
    'sub_total' => 1000.00,
    'discount' => 100.00, // Discount applied
    'tax_total' => 171.00, // Tax on (1000 - 100) = 900 * 19%
    'total' => 1071.00,
    'is_tax_charged' => true,
    'issued_at' => '2026-02-05T00:00:00Z',
]);
```

### Reverse Receipt (Credit Note)

```php
<?php

$reverseReceipt = $client->receipts->create([
    'organization_bank_account_id' => 'org_bankacc_xxx',
    'organization_receiver_user_id' => 'org_user_xxx',
    'receipt_number' => 'RCP-2026-0007',
    'currency' => 'EUR',
    'sub_total' => -500.00,
    'tax_total' => -95.00,
    'total' => -595.00,
    'is_tax_charged' => true,
    'is_reverse' => true, // Mark as reverse/credit
    'direction' => 'outbound',
    'issued_at' => '2026-02-05T00:00:00Z',
]);
```

## Listing Receipts

### Basic List

```php
<?php

$receipts = $client->receipts->list();

foreach ($receipts as $receipt) {
    echo "{$receipt->receipt_number}: {$receipt->total} {$receipt->currency}\n";
}
```

### With Filters

```php
<?php

// Filter by receiver
$receipts = $client->receipts->list([
    'organization_receiver_user_id' => 'org_user_xxx',
]);

// Filter by status
$paidReceipts = $client->receipts->list([
    'status' => 'paid',
]);

// Filter by direction
$inboundReceipts = $client->receipts->list([
    'direction' => 'inbound',
]);
```

### With Related Data

```php
<?php

$receipts = $client->receipts->list([
    'include' => [
        'receiver_user',
        'sender_user',
        'bank_account',
        'invoice',
        'taxes',
        'receipt_prefix',
    ],
]);

foreach ($receipts as $receipt) {
    echo "{$receipt->receipt_number}\n";
    echo "  From: {$receipt->sender_user?->data->name}\n";
    echo "  To: {$receipt->receiver_user?->data->name}\n";
    echo "  Total: {$receipt->total} {$receipt->currency}\n";
}
```

## Retrieving a Receipt

```php
<?php

$receipt = $client->receipts->retrieve('org_rct_xxx', [
    'include' => ['receiver_user', 'bank_account', 'taxes'],
]);

echo "Receipt: {$receipt->receipt_number}\n";
echo "Status: {$receipt->status}\n";
echo "Direction: {$receipt->direction}\n";
echo "Sub Total: {$receipt->sub_total}\n";
echo "Tax Total: {$receipt->tax_total}\n";
echo "Total: {$receipt->total} {$receipt->currency}\n";
echo "Tax Charged: " . ($receipt->is_tax_charged ? 'Yes' : 'No') . "\n";

if ($receipt->issued_at) {
    echo "Issued: {$receipt->issued_at}\n";
}

if ($receipt->paid_at) {
    echo "Paid: {$receipt->paid_at}\n";
}

// Show taxes
if (!empty($receipt->taxes->data)) {
    echo "Taxes:\n";
    foreach ($receipt->taxes->data as $tax) {
        echo "  - {$tax->amount} ({$tax->organization_tax_class_id})\n";
    }
}
```

## Updating a Receipt

```php
<?php

$receipt = $client->receipts->update('org_rct_xxx', [
    'status' => 'paid',
    'paid_at' => '2026-02-05T00:00:00Z',
]);

echo "Receipt updated: {$receipt->receipt_number}\n";
echo "Status: {$receipt->status}\n";
```

## Deleting a Receipt

```php
<?php

// Soft delete
$client->receipts->delete('org_rct_xxx'); // answers {"status": "ok"}
```

## Restoring a Receipt

```php
<?php

$client->receipts->restore('org_rct_xxx'); // a status too: read the record with retrieve()
```

## Tagging Receipts

```php
<?php

// The id of a tag that exists: see tags.md to find or create one. One the record already has is a 422
$client->receipts->addTag('org_rct_xxx', 'org_tag_xxx');

$client->receipts->removeTag('org_rct_xxx', 'org_tag_xxx');
```

See [Tags](tags.md).

## Receipt Prefixes

### Create Prefix

```php
<?php

$prefix = $client->receiptPrefixes->create([
    'name' => 'Standard Receipts',
    'prefix' => 'RCP',
    'current_number' => 1, // results in RCP-1, RCP-2 and so on
]);

echo "Created prefix: {$prefix->id}\n";
```

### List Prefixes

```php
<?php

$prefixes = $client->receiptPrefixes->list();

foreach ($prefixes as $prefix) {
    echo "{$prefix->prefix}: next {$prefix->formatted_number}\n";
}
```

## File Attachment

Every receipt may carry a file. Accepted types: PDF, PNG, JPEG, HEIC, HEIF, DOC, DOCX, TXT.

```php
<?php

// Attach a file when creating a receipt
$receipt = $client->receipts->create([
    'organization_bank_account_id' => 'org_bankacc_xxx',
    'organization_receiver_user_id' => 'org_user_xxx',
    'receipt_number' => 'RCP-2026-0008',
    'currency' => 'EUR',
    'sub_total' => 100.00,
    'tax_total' => 19.00,
    'total' => 119.00,
    'is_tax_charged' => true,
    'file' => new \CURLFile('/path/to/receipt.pdf', 'application/pdf', 'receipt.pdf'),
]);
```

```php
<?php

// Attach or replace a file on an existing receipt
$receipt = $client->receipts->update('org_rct_xxx', [
    'file' => new \CURLFile('/path/to/scan.jpg', 'image/jpeg', 'scan.jpg'),
]);
```

## Field Reference

### Required Fields

| Field | Type | Description |
|-------|------|-------------|
| `organization_bank_account_id` | string | Bank account ID |
| `organization_receiver_user_id` | string | Receiver user ID, required when `direction` is `outbound` |
| `currency` | string | ISO 4217 currency code |
| `sub_total` | numeric | Subtotal before tax |
| `total` | numeric | Total amount |
| `is_tax_charged` | boolean | Whether tax is included |
| `receipt_number` | string | Receipt number (required without prefix) |
| `organization_receipt_prefix_id` | string | Prefix ID (required without receipt_number) |

### Optional Fields

| Field | Type | Description |
|-------|------|-------------|
| `organization_sender_user_id` | string | Sender user ID |
| `organization_invoice_id` | string | Linked invoice ID |
| `organization_contract_id` | string | Linked contract ID |
| `tax_total` | numeric | Tax amount |
| `discount` | numeric | Discount amount |
| `status` | string | See [Status](#status) (default: `pending`) |
| `direction` | string | `inbound` or `outbound` |
| `is_reverse` | boolean | Whether this is a reverse/credit receipt |
| `issued_at` | datetime | Issue date |
| `due_at` | datetime | Due date |
| `paid_at` | datetime | Payment date |
| `taxes` | array | Tax breakdown |
| `file` | `\CURLFile` | Receipt file (PDF, PNG, JPEG, HEIC, HEIF, DOC, DOCX, TXT) |

### Tax Object Fields

| Field | Type | Description |
|-------|------|-------------|
| `organization_tax_class_id` | string | Tax class ID (required) |
| `organization_tax_rate_id` | string | Tax rate ID |
| `amount` | numeric | Tax amount |

### Include Options

| Include | Description |
|---------|-------------|
| `organization` | Organization details |
| `invoice` | Linked invoice |
| `bank_account` | Bank account details |
| `sender_user` | Sender user details |
| `receiver_user` | Receiver user details |
| `taxes` | Tax breakdown |
| `receipt_prefix` | Receipt prefix details |
| `tag_ids` | Associated tag IDs |
| `deleted_by_user` | User who deleted |

## Complete Example: Payment Recording

```php
<?php

use Enlivy\Enlivy;
use Enlivy\EnlivyClient;
use Enlivy\Exception\ValidationException;

Enlivy::setApiKey('1|your_token');
Enlivy::setOrganizationId('org_xxx');

$client = new EnlivyClient();

try {
    // 1. Create receipt prefix
    $prefix = $client->receiptPrefixes->create([
        'name' => 'Payment Receipts 2026',
        'prefix' => 'PAY',
        'current_number' => 1,
    ]);

    // 2. Name the bank account the money reached
    $bankAccount = $client->bankAccounts->retrieve('org_bankacc_xxx');

    // 3. Name the customer who paid
    $customer = $client->organizationUsers->retrieve('org_user_xxx');

    // 4. Create receipt for payment received
    $receipt = $client->receipts->create([
        'organization_bank_account_id' => $bankAccount->id,
        'organization_receiver_user_id' => $customer->id,
        'organization_receipt_prefix_id' => $prefix->id,
        'currency' => $bankAccount->currency,
        'sub_total' => 840.34,
        'tax_total' => 159.66,
        'total' => 1000.00,
        'is_tax_charged' => true,
        'direction' => 'outbound',
        'status' => 'paid',
        'issued_at' => gmdate('Y-m-d\TH:i:s\Z'),
        'paid_at' => gmdate('Y-m-d\TH:i:s\Z'),
    ]);

    // 5. Tag receipt: see tags.md
    $client->receipts->addTag($receipt->id, 'org_tag_xxx');

    echo "Receipt created: {$receipt->receipt_number}\n";
    echo "Total: {$receipt->total} {$receipt->currency}\n";
    echo "Status: {$receipt->status}\n";

} catch (ValidationException $e) {
    echo "Validation error: {$e->getMessage()}\n";
    print_r($e->errors());
}
```

## Related

- [Invoices](invoices.md) - Create invoices before receipts
- [Bank Accounts](bank-accounts.md) - Bank account for receipts
- [Organization Users](users.md) - Receipt recipients
- [Contracts](contracts.md) - Link receipts to contracts
