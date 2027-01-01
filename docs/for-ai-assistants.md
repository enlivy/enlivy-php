# For AI Assistants

Read this before you write code with `enlivy/enlivy-php`. Do not write from what you know of another library.

## A Call

`$client->{service}->{method}($id, $fields, $options)`. Fields are an array named as the API names them.

```php
use Enlivy\EnlivyClient;

$client = new EnlivyClient([
    'api_key' => getenv('ENLIVY_API_KEY'),
    'organization_id' => 'org_xxx', // used by every call
]);

// A draft has no number and no PDF
$draft = $client->invoices->create([
    'organization_receiver_user_id' => 'org_user_xxx',
    'organization_invoice_prefix_id' => 'org_invpfx_xxx', // without a prefix it never gets a number
    'status' => 'draft',
    'currency' => 'EUR',
    'payment_method' => 'bank_transfer',
    'issued_at' => '2026-02-05T00:00:00Z',
    'due_at' => '2026-03-07T00:00:00Z',
    'line_items' => [
        [
            'name_lang_map' => ['en' => 'Consulting'],
            'quantity' => 1,
            'price' => 250.00,
            'type' => 'service',
            'organization_tax_class_id' => 'org_tax_class_xxx', // without a tax class the line carries no tax
        ],
    ],
]);

// Issue it: it takes the next number of its prefix
$invoice = $client->invoices->update($draft->id, ['status' => 'pending']);
echo $invoice->formatted_number; // what the document shows; `number` is the count alone

// Only then email it, since a draft is emailed without its number. This sets the status `sent_email`: do not set it yourself
$client->invoices->email($invoice->id, ['message' => '<p>Your invoice is attached.</p>']);

// Read it with its records, and delete another
$invoice = $client->invoices->retrieve('org_inv_xxx', ['include' => ['receiver_user', 'line_items']]);
$client->invoices->delete('org_inv_yyy');
```

[From Draft to Sent](organization/invoices.md#from-draft-to-sent) says each step.

- The docblock of each method lists its fields, and the ones without `?` are required. Open it before you write the
  call: `vendor/enlivy/enlivy-php/src/Service/`. Read the notes under the fields, "What to send:" and "In some cases:",
  before you trust that a field with `?` may be left out.
- Values come from [`Enlivy\Enums`](enums.md). Do not guess one.
- An `include` adds related records to an answer: see [Includes](includes.md). Without it they are absent, not empty.
- An unknown service or method throws, and an unknown filter or `include` does too: read the message, which names what
  exists.

## Our Words

| Elsewhere | Here |
|-----------|------|
| `all()`, `index()` | `list()` |
| `get()`, `find()`, `show()` | `retrieve()` |
| `destroy()`, `remove()` | `delete()` |
| customer, client, supplier, contact | `organizationUsers` |
| subscription | `billingSchedules`: see [Billing Schedules](organization/billing-schedules.md) |
| plan | `billingPackages` |
| payment | `receipts`, or `bankTransactions` for a line of the bank |
| refund, credit note | `invoices->refund()` for a **paid** invoice. It returns a card payment for real. One not paid is [corrected otherwise](organization/invoices.md#correcting-an-invoice) |
| quote, estimate | `proposals` |
| lead, deal | `prospects` |
| webhook endpoint | `eventDestinations` |
| ticket | `helpdeskConversations` |
| `per_page` | `limit`, 50 at most |

## Options

The last argument is a `RequestOptions`, never an array:

```php
use Enlivy\Util\RequestOptions;

$client->invoices->list(['status_group' => 'unpaid'], new RequestOptions(organizationId: 'org_other', timeout: 60));
```

## Pages

```php
foreach ($client->invoices->list(['status_group' => 'unpaid', 'limit' => 50])->autoPagingIterator() as $invoice) {
    echo "{$invoice->formatted_number}: {$invoice->total} {$invoice->currency}\n";
}
```

A plain `foreach` over `list()` reads one page. Filters are in [Filters](filters.md).

## Errors

```php
use Enlivy\Exception\ApiException;
use Enlivy\Exception\NotFoundException;
use Enlivy\Exception\ValidationException;

try {
    $client->products->create(['type' => 'service', 'name_lang_map' => ['en' => 'Consulting'], 'price_map' => ['EUR' => 150.00]]);
} catch (ValidationException $e) {
    print_r($e->errors()); // ['field' => ['message']]
} catch (NotFoundException $e) {
    echo 'No such record';
} catch (ApiException $e) {
    echo $e->getRefusalCode() ?? $e->getMessage(); // what it may be: docs/errors.md
}
```

The SDK retries reads by itself. Add no retry loop around a write.

## Idempotency

Only `invoices->create()`, `receipts->create()`, `checkoutSessions->create()` and `accountingEntries->create()` take a
key. Any other call that carries one is refused with a `422`. A key does not expire: the same key with the same body
always answers the record it first made, and with another body it is a `422`. Use one key for one record, such as your
order's id.

```php
use Enlivy\Util\RequestOptions;

$client->invoices->create([
    'organization_receiver_user_id' => 'org_user_xxx',
    'organization_invoice_prefix_id' => 'org_invpfx_xxx',
    'status' => 'draft',
    'currency' => 'EUR',
    'payment_method' => 'bank_transfer',
    'line_items' => [
        ['name_lang_map' => ['en' => 'Consulting'], 'quantity' => 1, 'price' => 250.00, 'type' => 'service'],
    ],
], new RequestOptions(idempotencyKey: 'order-1042'));
```

## Money and Dates

- Money is in the currency's own unit: `250.00` is 250 euros, not cents. Answers hold numbers.
- Send a moment as `2026-02-05T10:00:00Z`, and a field that holds a day as `2026-02-05`.
- Moments are in UTC unless you state an offset, in filters too.
- A date range takes both ends. `due_at_to` alone is a `422`: send `due_at_from` with it, far enough back.
- Text in several languages goes in the `_lang_map` field: `['en' => 'Consulting', 'ro' => 'Consultanță']`.

## Files

```php
file_put_contents('invoice.pdf', $client->invoices->download('org_inv_xxx'));
```

An upload takes [two calls](organization/files.md): one answers a link to send the file to, the other makes the record.
Where a field takes a file itself, pass a `\CURLFile`.

## Webhooks

Verify with `WebhookEvent::fromRequest()`, and act once per event, since one may arrive twice. The SDK does not
remember them: keep the ids in a table of your own, as the
[full receiver](organization/event-destinations.md#receiving-a-webhook) does.

```php
use Enlivy\Exception\InvalidArgumentException;
use Enlivy\Webhook\WebhookEvent;

try {
    $event = WebhookEvent::fromRequest(
        (string) file_get_contents('php://input'), // the body as it arrived
        getallheaders(),
        (string) getenv('ENLIVY_WEBHOOK_SECRET'),
    );
} catch (InvalidArgumentException) {
    http_response_code(400);
    exit;
}

$id = $event->eventId ?? $event->id; // what to remember
```

`invoice.paid` comes when Enlivy collected the money. A bank transfer or cash that somebody records sends only
`invoice.updated`, so listen to both. Act when `status` is `paid`, `direction` is `outbound` and `type` is `standard` or
`advance`, once per invoice id: a paid proforma and a supplier's bill you paid send the same events. See
[Waiting for a payment](organization/event-destinations.md#waiting-for-a-payment).

## Usual Mistakes

Each call below is the right one.

```php
use Enlivy\EnlivyPortalClient;

// Emailing an invoice needs a `message`
$client->invoices->email('org_inv_xxx', [
    'send_to' => 'client@example.com',
    'message' => '<p>Your invoice is attached.</p>',
]);

// A bank line needs `hash` and `currency`. It has no `direction`: money out is a negative amount
$client->bankTransactions->create([
    'hash' => hash('sha256', '2026-02-05|250.00|Payment INV-2026-0001'),
    'title' => 'Payment INV-2026-0001',
    'amount' => 250.00,
    'currency' => 'EUR',
    'organization_bank_account_id' => 'org_bankacc_xxx',
]);

// There is no status `sent`, `void` or `open`. What is not paid yet is a group
$client->invoices->list(['status_group' => 'unpaid']);

// A proposal is sent once with send(). email() is for sending it again.
// send() sets the status `sent` even where no email account is connected, and then emails nobody: check first
$organization = $client->organizations->retrieve('org_xxx', ['include' => ['email_sending']]);
if ($organization->email_sending->connected) {
    $client->proposals->send('org_prop_xxx');
}

// A proposal line that names a product still needs its `price`: left out, the line costs 0. An invoice line takes the
// product's own price
$client->proposals->create([
    'organization_prospect_id' => 'org_pros_xxx',
    'currency' => 'EUR',
    'expires_at' => gmdate('Y-m-d', strtotime('+30 days')),
    'payments' => [
        [
            'name_lang_map' => ['en' => 'Payment'],
            'days_after_order' => 0,
            'line_items' => [['organization_product_id' => 'org_prod_xxx', 'quantity' => 5, 'price' => 150.00]],
        ],
    ],
]);

// Tags are records: pass the `id` of one that exists, never a name
$client->products->addTag('org_prod_xxx', 'org_tag_xxx');

// On a supplier's bill the supplier is the sender, and the totals are yours to state
$client->invoices->create([
    'direction' => 'inbound',
    'source' => 'external',
    'organization_sender_user_id' => 'org_user_xxx',
    'number' => 'F-1042',
    'status' => 'pending',
    'currency' => 'EUR',
    'issued_at' => '2026-02-05T00:00:00Z',
    'due_at' => '2026-03-07T00:00:00Z',
    'sub_total' => 1000.00,
    'tax_total' => 190.00,
    'total' => 1190.00,
]);

// The customer's own client needs the organization too, and the token of a session whose status is `success`
$portal = new EnlivyPortalClient([
    'portal_token' => 'session-uuid-token',
    'organization_id' => 'org_xxx',
]);
$portal->invoices->list(['status_group' => 'unpaid']);
```

The guides of each area are listed in the [README](../README.md#documentation).
