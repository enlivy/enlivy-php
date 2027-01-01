# Integrations

Connect Enlivy with third-party services like Stripe and ANAF (Romanian e-invoicing). Integrations use OAuth flows for secure connection.

## Key Concepts

### Integration Flow

1. **Initiate Connection**: Request OAuth connection with success/failure URLs
2. **User Authorization**: The user's browser posts the answer's `request_data` to its `request_url`, which leads to the service's OAuth page
3. **Callback Handling**: Service redirects back with authorization
4. **Use Integration**: Make API calls using the connected service

## Stripe Integration

Connect Stripe for payment processing on invoices.

### Initiate Stripe Connection

```php
<?php

use Enlivy\EnlivyClient;

$client = new EnlivyClient([
    'api_key' => '1|your_token',
    'organization_id' => 'org_xxx',
]);

// Start OAuth connection flow
$connection = $client->serviceIntegrationStripe->connect([
    'success_url' => 'https://yourapp.com/integrations/stripe/success',
    'failed_url' => 'https://yourapp.com/integrations/stripe/failed',
]);

// The user's browser posts request_data to request_url, and continues at Stripe
echo "<form method=\"post\" action=\"{$connection->request_url}\">";

foreach ($connection->request_data ?? [] as $name => $value) {
    echo "<input type=\"hidden\" name=\"{$name}\" value=\"{$value}\">";
}

echo '<button>Connect Stripe</button></form>';
```

### Stripe Webhook Callbacks

Monitor Stripe webhook events for your organization.

#### List Webhook Callbacks

```php
<?php

$callbacks = $client->stripeWebhookCallbacks->list([
    'limit' => 50,
]);

foreach ($callbacks as $callback) {
    echo "Event: {$callback->name}\n";
    echo "  Account: {$callback->account}\n";
    echo "  Status: {$callback->status}\n";
    echo "  Processed: {$callback->processed_at}\n";
}
```

#### Retrieve Webhook Callback

```php
<?php

$callback = $client->stripeWebhookCallbacks->retrieve('stripe_cn_wh_xxx');

echo "Event: {$callback->name}\n";
echo "Account: {$callback->account}\n";
echo "URL: {$callback->url}\n";
echo "Status: {$callback->status}\n";
echo "Payload: " . json_encode($callback->payload) . "\n";
echo "Logs: " . json_encode($callback->logs) . "\n";
echo "Summary: " . json_encode($callback->summary) . "\n";
echo "Processed at: {$callback->processed_at}\n";
```

#### Delete Webhook Callback

```php
<?php

$client->stripeWebhookCallbacks->delete('stripe_cn_wh_xxx');

echo "Webhook callback deleted\n";
```

### Stripe Webhook Callback Fields

| Field | Type | Description |
|-------|------|-------------|
| `id` | string | Callback ID |
| `organization_id` | string | Organization ID |
| `name` | string | Event name (e.g., invoice.paid) |
| `account` | string | Stripe account ID |
| `url` | string | Webhook URL |
| `payload` | object | Event payload |
| `logs` | array | Processing logs |
| `summary` | object | Processing summary |
| `status` | string | Processing status (success, failed) |
| `processed_at` | datetime | When processed |
| `created_at` | datetime | Creation timestamp |
| `updated_at` | datetime | Update timestamp |

## ANAF Integration (Romania)

Connect ANAF for Romanian e-invoicing (SPV/e-Factura).

### Initiate ANAF Connection

```php
<?php

$connection = $client->serviceIntegrationAnaf->connect([
    'success_url' => 'https://yourapp.com/integrations/anaf/success',
    'failed_url' => 'https://yourapp.com/integrations/anaf/failed',
]);

// Post $connection->request_data to $connection->request_url from the user's browser, as for Stripe
```

## Slack Integration

Connect Slack to deliver organization events to a workspace channel. A Slack
connection is one type of [event destination](organization/event-destinations.md)
(the other being a webhook).

### Initiate Slack Connection

```php
<?php

$connection = $client->serviceIntegrationSlack->connect([
    'success_url' => 'https://yourapp.com/integrations/slack/success',
    'failed_url' => 'https://yourapp.com/integrations/slack/failed',
]);

// Post $connection->request_data to $connection->request_url from the user's browser, as for Stripe
```

## Invoice Network Exchanges

Track PEPPOL/e-invoice submissions and their status.

### List Network Exchanges

```php
<?php

$exchanges = $client->invoiceNetworkExchanges->list([
    'organization_invoice_id' => 'org_inv_xxx',
]);

foreach ($exchanges as $exchange) {
    echo "Network: {$exchange->institution_id}\n"; // such as anaf
    echo "  Status: {$exchange->status}\n";
    echo "  Its id there: {$exchange->institution_exchange_id}\n";

    if ($exchange->rejection_reason) {
        echo "  Refused: {$exchange->rejection_reason}\n";
    }
}
```

| Status | Meaning |
|--------|---------|
| `pending`, `processing`, `success_in_exchange_queue` | On its way: the network has not answered |
| `success`, `success_pending_archive` | The network took it |
| `rejected`, `rejected_at_exchange`, `change_required` | The network refused it: read `rejection_reason`, correct the invoice and push it again |
| `failed`, `failed_credentials_expired` | It could not be sent. On the second, connect the network again |

Read one side with `direction`, `inbound` or `outbound`:

```php
<?php

$received = $client->invoiceNetworkExchanges->list(['direction' => 'inbound']);
```

### Retrieve Network Exchange

```php
<?php

$exchange = $client->invoiceNetworkExchanges->retrieve('org_inv_pne_xxx');

echo "Invoice: {$exchange->organization_invoice_id}\n";
echo "Network: {$exchange->institution_id}\n";
echo "Status: {$exchange->status}\n";
echo "Sent: {$exchange->created_at}\n";
echo "Last change: {$exchange->updated_at}\n";
```

### Recording an Inbound Bill

An inbound exchange can be read with two assistive includes that suggest how to record it,
so you are not re-deriving the supplier, account and tax treatment by hand:

```php
<?php

$exchange = $client->invoiceNetworkExchanges->retrieve('org_inv_pne_xxx', [
    'include' => 'recording_suggestions,tax_mapping',
]);
```

Both includes are **retrieve-only**: `list()` and `update()` refuse them before sending the
request.

`recording_suggestions` proposes the counterparty and the bank account to settle from, each
carrying the basis it was drawn from (`NetworkExchange\RecordingSuggestionBases`: payment
history, an identifier match, the organization owner, and so on).

`tax_mapping` is also available on its own, without loading the rest of the exchange:

```php
<?php

$mapping = $client->invoiceNetworkExchanges->taxMapping('org_inv_pne_xxx');

foreach ($mapping->treatments ?? [] as $treatment) {
    // Tax\MappingSuggestionOutcomes: candidates | no_tax | unmatched
    echo "{$treatment->category} at {$treatment->rate}%: {$treatment->suggestion}\n";

    $best = $treatment->candidates[0] ?? null;

    if ($treatment->vouched && $best !== null) {
        echo "  record with {$best->organization_tax_rate_id} ({$best->confidence}/100)\n";
    }
}
```

The mapping answers one entry per tax treatment the document states, and no `treatments` at all for
an exchange that cannot be read as a bill. `suggestion` is `candidates` when one or more of your
tax rates matched, `no_tax` when the treatment is a zero rate the document marks exempt,
zero-rated or outside scope, and `unmatched` when it declares tax that nothing in your catalog
explains, and that one needs a human.

Each candidate carries its `bases` (`Tax\MappingSuggestionBases`), the `evidence` behind them and a
`confidence` from 0 to 100. `vouched` is true only when the first candidate rests on your own
recording history (this supplier's past bills, or the organization's), so it is safe to apply
without asking. A match by category or rate alone, or a retired rate, is offered but never vouched,
and a rate charged by a supplier in another country carries the `foreign_jurisdiction` basis and
stays below the bar.
`derived_from` records what the reading started from, such as the counterparty country.

These are suggestions, not decisions: nothing is recorded until you create the invoice yourself.

## Complete Example: Stripe Payment Flow

```php
<?php

use Enlivy\Enlivy;
use Enlivy\EnlivyClient;
use Enlivy\Exception\ValidationException;

Enlivy::setApiKey('1|your_token');
Enlivy::setOrganizationId('org_xxx');

$client = new EnlivyClient();

try {
    // 1. Issue the invoice. Created as `pending` with a prefix, it is numbered at once
    $invoice = $client->invoices->create([
        'organization_receiver_user_id' => 'org_user_xxx',
        'organization_invoice_prefix_id' => 'org_invpfx_xxx',
        'status' => 'pending',
        'currency' => 'EUR',
        'source' => 'internal',
        'direction' => 'outbound',
        'payment_method' => 'stripe_card_payment',
        'delivery_method' => 'email',
        'issued_at' => gmdate('Y-m-d\TH:i:s\Z'),
        'due_at' => gmdate('Y-m-d\TH:i:s\Z', strtotime('+30 days')),
        'line_items' => [
            [
                'name_lang_map' => ['en' => 'Monthly Subscription'],
                'quantity' => 1,
                'price' => 99.00,
                'type' => 'service',
            ],
        ],
    ]);

    echo "Invoice {$invoice->formatted_number}: {$invoice->total} {$invoice->currency}\n";

    // 2. Email the customer a link to pay it by card, without signing in
    $client->invoices->sendPaymentLink($invoice->id, [
        'message' => 'You can pay this invoice online.',
    ]);

    // 3. Later: what Stripe told Enlivy. The paid invoice has the status `paid`
    $callbacks = $client->stripeWebhookCallbacks->list([
        'limit' => 10,
    ]);

    echo "\nRecent Stripe events:\n";
    foreach ($callbacks as $callback) {
        echo "  {$callback->name}: {$callback->status}\n";
    }

} catch (ValidationException $e) {
    echo "Validation error: {$e->getMessage()}\n";
    print_r($e->errors());
}
```

## Complete Example: Romanian E-Invoice (ANAF)

```php
<?php

use Enlivy\Enlivy;
use Enlivy\EnlivyClient;
use Enlivy\Exception\ValidationException;

Enlivy::setApiKey('1|your_token');
Enlivy::setOrganizationId('org_xxx');

$client = new EnlivyClient();

try {
    // 1. Issue the invoice. Created as `pending` with a prefix, it is numbered at once
    $invoice = $client->invoices->create([
        'organization_receiver_user_id' => 'org_user_xxx',
        'organization_invoice_prefix_id' => 'org_invpfx_xxx',
        'status' => 'pending',
        'currency' => 'RON',
        'source' => 'internal',
        'direction' => 'outbound',
        'payment_method' => 'bank_transfer',
        'delivery_method' => 'email',
        'issued_at' => gmdate('Y-m-d\TH:i:s\Z'),
        'due_at' => gmdate('Y-m-d\TH:i:s\Z', strtotime('+30 days')),
        'line_items' => [
            [
                'name_lang_map' => ['ro' => 'Servicii consultanta'],
                'quantity' => 10,
                'price' => 500.00,
                'type' => 'service',
                'organization_tax_class_id' => 'org_tax_class_xxx', // 21% TVA
            ],
        ],
    ]);

    echo "Invoice {$invoice->formatted_number} issued\n";

    // 2. Push it to ANAF, which must be connected
    $exchange = $client->invoices->peppolPush($invoice->id, 'anaf');
    echo "Sent to ANAF, where it is {$exchange->institution_exchange_id}\n";

    // 3. ANAF answers later: read the exchange again, from a job of yours
    $exchange = $client->invoiceNetworkExchanges->retrieve($exchange->id);

    echo match ($exchange->status) {
        'success', 'success_pending_archive' => "ANAF took it\n",
        'rejected', 'rejected_at_exchange' => "ANAF refused it: {$exchange->rejection_reason}\n",
        default => "No answer yet: {$exchange->status}\n",
    };

} catch (ValidationException $e) {
    echo "Validation error: {$e->getMessage()}\n";
    print_r($e->errors());
}
```

## Available Integrations

| Integration | Purpose | Region |
|-------------|---------|--------|
| Stripe | Payment processing | Global |
| ANAF | E-invoicing (e-Factura) | Romania |

## Security Notes

1. **OAuth Flow**: Integrations use secure OAuth flows, not API keys
2. **Success/Failed URLs**: Always provide HTTPS URLs for callbacks
3. **Webhook Verification**: Stripe webhooks are verified before processing
4. **Token Security**: Integration tokens are stored encrypted

## Related

- [Invoices](organization/invoices.md) - Create invoices for payment
- [Event Destinations](organization/event-destinations.md) - Get notified of integration events (webhooks, Slack)
- [OAuth](oauth.md) - OAuth authentication patterns
