# Bank Accounts

Manage organization bank accounts for invoicing and payment tracking.

## Key Concepts

### Account Types

| Type | Description |
|------|-------------|
| `standard` | Traditional bank account with IBAN/SWIFT |
| `paypal` | PayPal account |
| `stripe` | Stripe connected account |
| `cash` | Cash in hand: no bank, no `account_information` |

### Account Information

Bank account details are stored in the `account_information` object. The structure depends on the account type.

## Creating Bank Accounts

### Standard Bank Account

```php
<?php

use Enlivy\EnlivyClient;

$client = new EnlivyClient([
    'api_key' => '1|your_token',
    'organization_id' => 'org_xxx',
]);

$bankAccount = $client->bankAccounts->create([
    // Required fields
    'name' => 'Main Business Account',
    'currency' => 'EUR',
    'bank_name' => 'Banca Transilvania',
    'bank_address' => 'Str. George Baritiu 8, Cluj-Napoca, Romania',
    'bank_country_code' => 'RO',

    // Account details (required)
    'account_information' => [
        'iban' => 'RO49BTRLEURCRT0123456789',
        'swift' => 'BTRLRO22',
    ],

    // Optional
    'type' => 'standard', // standard (default), paypal, stripe, cash
    'balance' => 0.00,
]);

echo "Bank account created: {$bankAccount->id}\n";
```

### Bank Account with Payment QR Codes

The QR codes a screen offers for an invoice paid to this account:

```php
<?php

$bankAccount = $client->bankAccounts->create([
    'name' => 'EUR Business Account',
    'currency' => 'EUR',
    'bank_name' => 'ING Bank',
    'bank_address' => 'Str. Ion Mihalache 1, Bucharest, Romania',
    'bank_country_code' => 'RO',
    'account_information' => [
        'iban' => 'RO49INGBEURCRT0123456789',
        'swift' => 'INGBROBU',
    ],

    // The invoice's own bank_account_payment_qr_types decides what its document shows
    'payment_qr_types' => [
        'sepa',       // SEPA payment QR
        'iso_20022',  // ISO 20022 standard
        'ropay',      // Romanian RoPay QR
    ],
]);
```

### PayPal Account

```php
<?php

$paypalAccount = $client->bankAccounts->create([
    'name' => 'PayPal Business',
    'currency' => 'USD',
    'bank_name' => 'PayPal',
    'bank_address' => '2211 N First Street, San Jose, CA 95131, USA',
    'bank_country_code' => 'US',
    'type' => 'paypal',
    'account_information' => [
        'email' => 'business@company.com',
    ],
]);
```

### Stripe Account

```php
<?php

$stripeAccount = $client->bankAccounts->create([
    'name' => 'Stripe Payments',
    'currency' => 'EUR',
    'bank_name' => 'Stripe',
    'bank_address' => '354 Oyster Point Blvd, South San Francisco, CA 94080, USA',
    'bank_country_code' => 'US',
    'type' => 'stripe',
    'account_information' => [
        'account_id' => 'acct_xxx123',
    ],
]);
```

## Listing Bank Accounts

### Basic List

```php
<?php

$accounts = $client->bankAccounts->list();

foreach ($accounts as $account) {
    echo "{$account->name} ({$account->currency})\n";
    echo "  Bank: {$account->bank_name}\n";
    echo "  Type: {$account->type}\n";

    if ($account->type === 'standard') {
        echo "  IBAN: {$account->account_information['iban']}\n";
    }
}
```

### By Currency or Type

The list takes no filter on the currency or the type. Pick the accounts from the answer:

```php
<?php

$accounts = $client->bankAccounts->list(['limit' => 50]);

$eurAccounts = array_filter($accounts->data, fn ($account) => $account->currency === 'EUR');
$standardAccounts = array_filter($accounts->data, fn ($account) => $account->type === 'standard');
```

### With Related Data

```php
<?php

$accounts = $client->bankAccounts->list([
    'include' => ['organization', 'tag_ids'],
]);

foreach ($accounts as $account) {
    echo "{$account->name}: " . implode(', ', $account->tag_ids ?? []) . "\n";
}
```

## Retrieving a Bank Account

```php
<?php

$account = $client->bankAccounts->retrieve('org_bankacc_xxx');

echo "Name: {$account->name}\n";
echo "Currency: {$account->currency}\n";
echo "Bank: {$account->bank_name}\n";
echo "Bank Country: {$account->bank_country_code}\n";
echo "Balance: {$account->balance}\n";

// Access account details based on type
switch ($account->type) {
    case 'standard':
        echo "IBAN: {$account->account_information['iban']}\n";
        echo "SWIFT: {$account->account_information['swift']}\n";
        break;
    case 'paypal':
        echo "Email: {$account->account_information['email']}\n";
        break;
    case 'stripe':
        echo "Account ID: {$account->account_information['account_id']}\n";
        break;
}

// Check QR types
if (!empty($account->payment_qr_types)) {
    echo "QR Types: " . implode(', ', $account->payment_qr_types) . "\n";
}
```

## Updating a Bank Account

```php
<?php

$account = $client->bankAccounts->update('org_bankacc_xxx', [
    'name' => 'Primary EUR Account',
    'balance' => 15000.00,
    'payment_qr_types' => ['sepa', 'iso_20022'],
]);

echo "Updated: {$account->name}\n";
```

## Deleting a Bank Account

```php
<?php

// Soft delete
$client->bankAccounts->delete('org_bankacc_xxx'); // answers {"status": "ok"}
```

## Restoring a Deleted Bank Account

```php
<?php

$client->bankAccounts->restore('org_bankacc_xxx'); // a status too: read the record with retrieve()
```

## Tagging Bank Accounts

```php
<?php

// The id of a tag that exists: see tags.md to find or create one. One the record already has is a 422
$client->bankAccounts->addTag('org_bankacc_xxx', 'org_tag_xxx');

$client->bankAccounts->removeTag('org_bankacc_xxx', 'org_tag_xxx');
```

See [Tags](tags.md).

## Using Bank Accounts in Invoices

When creating invoices, specify the bank account for payment details:

```php
<?php

$invoice = $client->invoices->create([
    'organization_receiver_user_id' => 'org_user_xxx',
    'organization_invoice_prefix_id' => 'org_invpfx_xxx',
    'organization_bank_account_id' => 'org_bankacc_xxx', // Payment details on invoice
    'status' => 'draft',
    'currency' => 'EUR',
    'source' => 'internal',
    'direction' => 'outbound',
    'payment_method' => 'bank_transfer',
    'delivery_method' => 'email',
    'line_items' => [
        [
            'name_lang_map' => ['en' => 'Consulting Services'],
            'quantity' => 10,
            'price' => 100.00,
            'type' => 'service',
        ],
    ],
]);

// The invoice PDF will include bank account details
// Name QR codes on the invoice itself, with bank_account_payment_qr_types
```

## Field Reference

### Required Fields

| Field | Type | Description |
|-------|------|-------------|
| `name` | string | Unique account name (max 255 chars) |
| `currency` | string | ISO 4217 currency code |
| `bank_name` | string | Bank name (max 255 chars) |
| `bank_address` | string | Bank address (max 255 chars) |
| `bank_country_code` | string | Bank country (ISO 3166-1 alpha-2) |
| `account_information` | object | Account details (structure depends on type) |

An account of type `cash` takes `name`, `currency` and `type` alone.

### Optional Fields

| Field | Type | Description |
|-------|------|-------------|
| `type` | string | Account type: `standard` (default), `paypal`, `stripe`, `cash` |
| `balance` | numeric | Current balance |
| `payment_qr_types` | array | QR code types: `iso_20022`, `ropay`, `sepa` |

### Account Information by Type

| Type | Keys |
|------|------|
| `standard` | `iban`, `swift` |
| `paypal` | `email` |
| `stripe` | `account_id` |
| `cash` | none |

### Payment QR Types

| Type | Description |
|------|-------------|
| `iso_20022` | ISO 20022 standard QR code |
| `ropay` | Romanian RoPay payment QR |
| `sepa` | SEPA payment QR code |

### Include Options

| Include | Description |
|---------|-------------|
| `organization` | Organization details |
| `tag_ids` | Associated tag IDs |
| `deleted_by_user` | User who deleted (if soft-deleted) |

## Recording a Bank Transaction

A line of a bank statement. The sign of `amount` is its direction: above zero the money came in, below
zero it went out. There is no `direction` to send, though the record answers one and
`list()` filters by it: `['direction' => 'inbound']`.

```php
<?php

$line = ['date' => '2026-02-05', 'amount' => '250.00', 'details' => 'Payment INV-2026-0001'];

$transaction = $client->bankTransactions->create([
    // The line's own reference at the bank, or a hash of what the statement prints on it
    'hash' => hash('sha256', implode('|', $line)),
    'title' => $line['details'],
    'amount' => 250.00, // a payment you made: -250.00
    'currency' => 'EUR',
    'created_at' => $line['date'], // the day of the line
    'organization_bank_account_id' => 'org_bankacc_xxx',
    'sender_label' => 'Acme Corp', // as the bank prints it
]);

// The line paid an invoice
$client->bankTransactions->recordDocumentPayment($transaction->id, [
    'connection_entity_type' => 'invoice',
    'connection_entity_id' => 'org_inv_xxx',
]);

// Its status is yours to set
$client->invoices->update('org_inv_xxx', [
    'status' => 'paid',
    'paid_at' => '2026-02-05T00:00:00Z',
]);
```

| Field | Rule |
|-------|------|
| `hash` | Required, up to 255 characters, unique within the bank account: the same line sent twice is refused with a `422`. Build it from the line itself, so an import run again makes the same one |
| `title` | Required, up to 255 characters |
| `amount` | Required: above zero came in, below zero went out |
| `currency` | Required, ISO 4217 |
| `created_at` | The day of the line: today when left out |
| `organization_bank_account_id` | The account it is on |
| `sender_label`, `receiver_label` | The names the bank prints |
| `organization_bank_transaction_cost_type_id` | What the line is for |

Two lines alike in every column need something more in the `hash`, such as their position in the statement.

To tie the line in the same call, name its cost type and the documents:

```php
<?php

$transaction = $client->bankTransactions->create([
    'hash' => 'BT-2026-02-05-000123',
    'title' => 'Payment INV-2026-0001 and INV-2026-0002',
    'amount' => 400.00,
    'currency' => 'EUR',
    'organization_bank_account_id' => 'org_bankacc_xxx',
    'organization_bank_transaction_cost_type_id' => 'org_banktrct_xxx', // required with connection_entities
    'connection_entities' => [
        ['connection_entity_type' => 'invoice', 'connection_entity_id' => 'org_inv_xxx', 'amount' => 250.00],
        ['connection_entity_type' => 'invoice', 'connection_entity_id' => 'org_inv_yyy', 'amount' => 150.00],
    ],
]);
```

`connection_entity_type` is `invoice`, `receipt`, `bank_transaction`, `user`, `payslip`,
`tax_filing_period` or `cash_register_z_report`, among those the cost type takes.

Read what a line is tied to with the `connection_entities` include:

```php
<?php

$transaction = $client->bankTransactions->retrieve('org_banktran_xxx', [
    'include' => ['connection_entities'],
]);

foreach ($transaction->connection_entities->data as $connection) {
    echo "{$connection->connection_entity_type} {$connection->connection_entity_id}: {$connection->amount}\n";
}
```

| Field of a connection | Meaning |
|-----------------------|---------|
| `id` | The connection's own id |
| `connection_entity_type`, `connection_entity_id` | The document |
| `amount` | What of the line went to it, in the line's currency |
| `settled_amount`, `settled_currency` | What it settled of the document, when that is in another currency |
| `source` | What made the connection |
| `created_by_user_id`, `created_at`, `updated_at`, `deleted_at` | Who and when |

What an invoice was paid is read on the invoice: see [What Was Paid](invoices.md#what-was-paid).

A whole statement is better uploaded: see [Data Imports](data-imports.md).

## Recording a Document Payment

Record that a bank transaction paid an invoice or a receipt. The transaction is filed under a cost type
that takes that document, and the document takes its share of the money:

```php
<?php

$transaction = $client->bankTransactions->recordDocumentPayment('org_banktran_xxx', [
    'connection_entity_type' => 'invoice', // or 'receipt'
    'connection_entity_id' => 'org_inv_xxx',
    // 'organization_bank_transaction_cost_type_id' => 'org_banktrct_xxx',
    // 'amount' => 250.00,
]);
```

| Field | Rule |
|-------|------|
| `connection_entity_type` | Required: `invoice` or `receipt` |
| `connection_entity_id` | Required: the document's id |
| `organization_bank_transaction_cost_type_id` | Nullable: without it the API picks a cost type that takes the document, or answers `422` when it cannot decide |
| `amount` | Optional, greater than 0: defaults to what the transaction has not settled yet, and can never take more |

The money must flow the document's way (an inbound transaction pays an outbound document), and a
document is recorded once per transaction; both are refused with a `422`. The document's own status
is left as it was: set it yourself when it is paid. The call answers the updated bank transaction.

## Complete Example: Bank Account Setup

```php
<?php

use Enlivy\Enlivy;
use Enlivy\EnlivyClient;
use Enlivy\Exception\ValidationException;

Enlivy::setApiKey('1|your_token');
Enlivy::setOrganizationId('org_xxx');

$client = new EnlivyClient();

try {
    // 1. Create main EUR account
    $eurAccount = $client->bankAccounts->create([
        'name' => 'Main EUR Account',
        'currency' => 'EUR',
        'bank_name' => 'Banca Transilvania',
        'bank_address' => 'Str. George Baritiu 8, Cluj-Napoca, Romania',
        'bank_country_code' => 'RO',
        'type' => 'standard',
        'account_information' => [
            'iban' => 'RO49BTRLEURCRT0123456789',
            'swift' => 'BTRLRO22',
        ],
        'payment_qr_types' => ['sepa', 'ropay'],
    ]);

    // 2. Create RON account
    $ronAccount = $client->bankAccounts->create([
        'name' => 'RON Operations Account',
        'currency' => 'RON',
        'bank_name' => 'Banca Transilvania',
        'bank_address' => 'Str. George Baritiu 8, Cluj-Napoca, Romania',
        'bank_country_code' => 'RO',
        'type' => 'standard',
        'account_information' => [
            'iban' => 'RO49BTRLRONCRT0123456789',
            'swift' => 'BTRLRO22',
        ],
        'payment_qr_types' => ['ropay'],
    ]);

    // 3. Tag accounts: see tags.md
    $client->bankAccounts->addTag($eurAccount->id, 'org_tag_xxx');

    echo "Bank accounts created successfully!\n";
    echo "EUR Account: {$eurAccount->id}\n";
    echo "RON Account: {$ronAccount->id}\n";

} catch (ValidationException $e) {
    echo "Validation error: {$e->getMessage()}\n";
    print_r($e->errors());
}
```

## Related

- [Invoices](invoices.md) - Link bank accounts to invoices
- [Receipts](receipts.md) - Track payments to bank accounts
- [Data Imports](data-imports.md) - Upload statements and resume a stopped run
