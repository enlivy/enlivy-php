# Event Destinations

Receive real-time events when things happen in Enlivy. An **event destination**
is somewhere events are delivered to: either an HTTPS **webhook** endpoint or a
**Slack** channel. Each destination has one or more **subscriptions** (the events
it cares about), and every delivery attempt is recorded so you can inspect it.

## Key concepts

- **Destination**: `type` (`webhook` or `slack`), plus where to deliver
  (`destination_url` for webhooks, `config.channel` for Slack). An installed
  [App](apps.md) that declares webhooks appears as a third type, `app`, which is
  read here but created, changed and removed with its installation.
- **Subscription**: an `event` to listen for, with optional `includes` (related
  data to embed in the payload).
- **Delivery**: a single attempt to deliver an event to a destination, with its
  request/response and `status`.

## Creating a destination

### Webhook

```php
<?php

use Enlivy\EnlivyClient;

$client = new EnlivyClient([
    'api_key' => '1|your_token',
    'organization_id' => 'org_xxx',
]);

$destination = $client->eventDestinations->create([
    'type' => 'webhook',
    'destination_url' => 'https://your-app.com/webhooks/enlivy',
    'is_active' => true,
    'events' => [
        ['event' => 'invoice.created', 'includes' => null],
        ['event' => 'invoice.updated', 'includes' => null],
        ['event' => 'contract.created', 'includes' => null],
        ['event' => 'prospect.created', 'includes' => null],
    ],
]);

echo "Destination created: {$destination->id}\n";
echo "Signing secret: {$destination->signing_secret}\n"; // whsec_…: store this securely
```

The signing secret is answered only here and by `rotateSecret()`; every other read (`list()`,
`retrieve()`, `update()`, includes) leaves `signing_secret` null. The webhook address must be public:
a private or loopback address is a `422`.

#### Receiving the secret sealed

A caller whose answers may be logged or relayed (a CLI, an agent) sends a `recipient_key`, an X25519
public key it made on its own machine (32 bytes, base64url without padding). The secret then comes
back only as `sealed_signing_secret`, encrypted to that key; `signing_secret` stays null. The sealed
shape and the opening recipe are `$client->discovery->appsSchema('sealed_secret')`; the SDK does not
open it. An OAuth token issued to a public client or to Enlivy's own clients must send a key (`422`
otherwise); an API key or a dashboard sign-in may leave it out.

```php
<?php

$destination = $client->eventDestinations->create([
    'type' => 'webhook',
    'destination_url' => 'https://your-app.com/webhooks/enlivy',
    'events' => [
        ['event' => 'invoice.paid', 'includes' => null],
        ['event' => 'invoice.updated', 'includes' => null],
    ],
    'recipient_key' => 'your_x25519_public_key_base64url',
]);

$sealed = $destination->sealed_signing_secret; // open on the machine holding the private key
```

#### Rotating the secret

```php
<?php

$destination = $client->eventDestinations->rotateSecret('org_wh_xxx');
echo $destination->signing_secret;            // the new secret, this once
echo $destination->signing_secret_rotated_at;

$sealed = $client->eventDestinations->rotateSecret('org_wh_xxx', [
    'recipient_key' => 'your_x25519_public_key_base64url',
])->sealed_signing_secret;
```

The previous secret keeps verifying for 24 hours after the rotation, so a receiver switches without
losing deliveries: [accept both](#while-a-secret-is-rotated) until 24 hours after `signing_secret_rotated_at`.

### Slack

```php
<?php

$destination = $client->eventDestinations->create([
    'type' => 'slack',
    'name' => 'Finance alerts',
    'organization_api_credential_id' => 'org_apicred_xxx', // the connected Slack workspace
    'config' => ['channel' => '#finance'],
    'is_active' => true,
    'events' => [
        ['event' => 'invoice.paid', 'includes' => null], // what Enlivy collected: see Waiting for a Payment
        ['event' => 'contract.all_parties_signed', 'includes' => null],
    ],
]);
```

### With includes

Embed related data in the delivered payload:

```php
<?php

$destination = $client->eventDestinations->create([
    'type' => 'webhook',
    'destination_url' => 'https://your-app.com/webhooks/enlivy',
    'is_active' => true,
    'events' => [
        ['event' => 'invoice.created', 'includes' => ['line_items', 'receiver_user', 'sender_user']],
        ['event' => 'contract.created', 'includes' => ['contract_parties', 'contract_chapters']],
    ],
]);
```

The names are those of the record's own [includes](../includes.md); one the event does not take is a `422`
that lists those it does.

## Available events

Event names are also available as the `Enlivy\Enums\EventDelivery\TriggerEvent`
enum (`TriggerEvent::values()` returns the full list). Common ones:

| Event | Description |
|-------|-------------|
| `invoice.created` / `invoice.updated` / `invoice.deleted` / `invoice.restored` | Invoice lifecycle |
| `invoice.paid` | Enlivy collected an invoice's money. Not sent for a payment somebody records: see [below](#waiting-for-a-payment) |
| `receipt.created` / `receipt.updated` / `receipt.deleted` / `receipt.restored` | Receipt lifecycle |
| `contract.created` / `contract.updated` / `contract.deleted` / `contract.restored` | Contract lifecycle |
| `contract.all_parties_signed` | Every party signed a contract |
| `contract_signature.created` / `contract_signature.updated` | Signature activity |
| `prospect.created` / `prospect.updated` / `prospect.deleted` / `prospect.restored` | Prospect lifecycle |
| `prospect_activity.created` / `prospect_activity.updated` | Prospect activity |
| `proposal.created` / `proposal.sent` / `proposal.accepted` / `proposal.rejected` / `proposal.expired` | Proposal lifecycle |
| `billing_package.created` / `billing_package.updated` | Billing package changes |
| `billing_schedule.created` / `billing_schedule.updated` | Billing schedule changes |
| `billing_scheduled_payment.created` / `billing_scheduled_payment.updated` | Scheduled payments |
| `payslip.created` / `payslip.updated` | Payslip changes |
| `product.created` / `product.updated` | Product changes |
| `project.created` / `project.member.created` | Project & membership changes |
| `bank_account.created` / `bank_transaction.created` | Banking changes |
| `network_exchange.created` / `network_exchange.updated` | PEPPOL network exchange |
| `user.created` / `user.updated` | Organization user changes |
| `helpdesk_conversation.created` / `.assigned` / `.resolved` / `.closed` / `.reopened` | Helpdesk conversation lifecycle |
| `helpdesk_conversation.snoozed` / `.unsnoozed` | A snooze set, and a snooze running out |
| `helpdesk_conversation.rated` | A customer rating |
| `helpdesk_conversation.unanswered` | The team's reply turned due soon |
| `helpdesk_conversation.overdue` | The team's reply passed its reply target |
| `helpdesk_conversation.deleted` / `.restored` | Conversation trashed or restored |
| `helpdesk_conversation_message.created` / `.updated` | Messages on a conversation; the payload names its inbox |

### Waiting for a payment

| What is paid | Event | `data.type` | `data.direction` |
|--------------|-------|-------------|------------------|
| Your invoice by card, charged by Enlivy or paid online by the customer | `invoice.paid` | `standard` or `advance` | `outbound` |
| Your invoice by bank transfer or cash, recorded with `update(['status' => 'paid'])` or in the Enlivy app | `invoice.updated`, with `data.status` `paid` | `standard` or `advance` | `outbound` |
| The invoice Enlivy makes from a paid proforma of a proposal, a billing schedule or a checkout | `invoice.paid`, under the new invoice's own `data.id` | `standard` | `outbound` |
| A proforma by card | `invoice.paid` | `proforma` | `outbound` |
| A proforma recorded as paid, or whose invoice was paid | `invoice.updated`, with `data.status` `paid` | `proforma` | `outbound` |
| A supplier's bill you paid | `invoice.updated`, with `data.status` `paid` | `standard` | `inbound` |

Subscribe to both events, and act when `data.status` is `paid`, `data.direction` is `outbound` and `data.type` is
`standard` or `advance`. Any later change of a paid invoice sends `invoice.updated` again, so act once per `data.id`.
An invoice created already `paid` sends only `invoice.created`: if you create invoices that way, subscribe to it too.

A proforma and its invoice state the same money, so do not act on both. A proforma you wrote yourself gets no invoice
until you issue one from it: if you deliver on the proforma, act on that `data.id` and skip the invoice that names it in
`organization_invoice_id`.

## Listing destinations

```php
<?php

$destinations = $client->eventDestinations->list([
    'include' => 'event_subscriptions',
]);

foreach ($destinations as $destination) {
    $status = $destination->is_active ? 'Active' : 'Inactive';
    echo "[{$destination->type}] {$destination->destination_url} - {$status}\n";
}
```

Available includes: `organization`, `deleted_by_user`, `event_subscriptions`,
`event_deliveries`.

## Retrieving, updating, deleting

```php
<?php

$destination = $client->eventDestinations->retrieve('org_wh_xxx');

// Replace the subscription set
$client->eventDestinations->update('org_wh_xxx', [
    'events' => [
        ['event' => 'invoice.created', 'includes' => ['line_items']],
        ['event' => 'invoice.updated', 'includes' => null],
        ['event' => 'invoice.paid', 'includes' => null],
    ],
]);

// Disable without deleting
$client->eventDestinations->update('org_wh_xxx', ['is_active' => false]);

// Delete
$client->eventDestinations->delete('org_wh_xxx');
```

## Sending a test

```php
<?php

$delivery = $client->eventDestinations->test('org_wh_xxx', ['event' => 'invoice.paid']);
echo "{$delivery->event}: {$delivery->status}\n";
```

A test is built from the organization's own records and answers its delivery. `event` is any `TriggerEvent`,
and may be left out. `api_version` writes this one test in another version and changes nothing else, so you
can check your receiver before you move the destination.

## Subscriptions & delivery logs

```php
<?php

// All subscriptions across the organization's destinations
$subscriptions = $client->eventDestinations->subscriptions();

// Delivery attempts, filterable
$deliveries = $client->eventDestinations->deliveries([
    'organization_event_destination_id' => 'org_wh_xxx',
    'status' => ['failed'],
    'created_at_from' => '2026-06-01T00:00:00Z',
    'created_at_to' => gmdate('Y-m-d\TH:i:s\Z'),
]);

foreach ($deliveries as $delivery) {
    echo "{$delivery->event}: {$delivery->status} ({$delivery->response_status})\n";
}

// A single delivery
$delivery = $client->eventDestinations->retrieveDelivery('org_wh_ev_n_xxx');
```

Delivery filters: `organization_event_destination_id`, `event`, `status`,
`created_at_from`/`created_at_to`, `updated_at_from`/`updated_at_to`.

A delivery to an `app` destination carries its `status` and `response_status` but no `response` body:
what the App's service answered stays with the App.

## Receiving a webhook

`WebhookEvent::fromRequest()` verifies a request and reads it, in one step. Give it the body as it arrived,
the request's headers and the destination's signing secret, written as it was shown, `whsec_` included.

The headers are an array of names to values, or to lists of values, in any letter case: what `getallheaders()`
returns, or a framework's header bag. `$_SERVER` is not one: it writes `webhook-id` as `HTTP_WEBHOOK_ID`.

```php
<?php
// webhook-handler.php

use Enlivy\Exception\InvalidArgumentException;
use Enlivy\Webhook\WebhookEvent;

$payload = (string) file_get_contents('php://input');
$secret = getenv('ENLIVY_WEBHOOK_SECRET'); // the destination's signing secret, from where you keep secrets

if (empty($secret)) {
    http_response_code(500); // not set: Enlivy tries the delivery again
    exit;
}

try {
    $event = WebhookEvent::fromRequest($payload, getallheaders(), $secret);
} catch (InvalidArgumentException $e) {
    // A header is missing, the signature or the time does not hold, or the body is not a delivery
    http_response_code(400);
    exit;
}

// A table of yours with one row an event, `event_id` its primary key. If anything below fails, the row is not
// kept, the answer is a 500, and Enlivy sends the delivery again.
$database = new PDO('mysql:host=localhost;dbname=app', 'app', getenv('DATABASE_PASSWORD'));
$database->beginTransaction();

$row = $database->prepare('INSERT IGNORE INTO handled_events (event_id) VALUES (?)');
$row->execute([$event->eventId ?? $event->id]);
$isNew = $row->rowCount() === 1;

if ($isNew) {
    // A customer's payment: not a proforma, nor a supplier's bill you paid
    $isCustomerPayment = fn (object $invoice): bool => $invoice->status === 'paid'
        && $invoice->direction === 'outbound'
        && in_array($invoice->type, ['standard', 'advance'], true);

    // Your own work, by kind of event. Act once per invoice: a paid one may be updated again
    match ($event->type) {
        'invoice.paid', 'invoice.updated' => $isCustomerPayment($event->data)
            && error_log("Paid: {$event->data->formatted_number}"),
        'contract.all_parties_signed' => error_log("Signed: {$event->data->title}"),
        default => null,
    };
}

$database->commit();
http_response_code(200);
```

In Laravel, where `ProcessEnlivyWebhook` is a queued job of yours that acts once per id, as above:

```php
<?php
// routes/api.php (your Laravel app)

use Enlivy\Exception\InvalidArgumentException;
use Enlivy\Webhook\WebhookEvent;
use Illuminate\Http\Request;

Route::post('/webhooks/enlivy', function (Request $request) {
    $secret = config('services.enlivy.webhook_secret');
    abort_if(empty($secret), 500, 'The webhook secret is not set.');

    try {
        $event = WebhookEvent::fromRequest($request->getContent(), $request->headers->all(), $secret);
    } catch (InvalidArgumentException $e) {
        return response()->json(['error' => 'Invalid delivery'], 400);
    }

    dispatch(new ProcessEnlivyWebhook($event->eventId ?? $event->id, $event->type, $event->data->toArray()));

    return response()->json(['received' => true]);
});
```

### What is verified

The signature in `webhook-signature` covers `webhook-id`, `webhook-timestamp` and the body, as
[Standard Webhooks](https://www.standardwebhooks.com/) describes. A delivery whose time is more than five
minutes from yours is refused, so somebody who kept one cannot send it to you later. Within those minutes the
same delivery still verifies, and Enlivy itself may send one twice: act once per `event_id`. Change the five
minutes with `tolerance`, in seconds: `fromRequest($payload, $headers, $secret, tolerance: 120)`.

An empty secret, a blank one and a `whsec_` secret that was not copied whole are refused.

### While a secret is rotated

After `rotateSecret()` a delivery is signed with both secrets for 24 hours. Pass the current one and the
previous one, and no delivery is lost while you switch. The previous one may be `null` or blank:

```php
use Enlivy\Webhook\WebhookEvent;

$event = WebhookEvent::fromRequest((string) file_get_contents('php://input'), getallheaders(), [
    getenv('ENLIVY_WEBHOOK_SECRET'),
    getenv('ENLIVY_PREVIOUS_WEBHOOK_SECRET') ?: null,
]);
```

### Deliveries to an App

An [App's](../developer-apps.md) deliveries are verified the same way, with the App's webhook secret. One
address receives them for every organization, so each carries `organization_id` (`$organizationId`) and
`installation_id` (`$installationId`).

### The older header

A destination's deliveries also carry a `Signature` header, which `WebhookSignature::verify()` and
`WebhookEvent::constructFrom()` check. Do not build on it: it covers the body alone, with the current secret
alone, so a delivery kept by somebody verifies forever. `fromRequest()` does not read it, and a delivery to an
App does not carry it.

## Delivered payload structure

```json
{
    "id": "org_wh_ev_n_37fXvLq2ZkTn8RbYcW4sJdHaMpE",
    "event_id": "evt_37fXvM1uGxPo5NtQeKr7CyBzVwA",
    "event": "invoice.created",
    "api_version": "2026-12-30",
    "occurred_at": "2026-12-30T10:30:00Z",
    "data": {
        "id": "org_inv_37fXvKc9DhSm3LfUaTg6XiEjWoB",
        "total": 1190.00,
        "currency": "EUR",
        "status": "draft",
        "line_items": [],
        "receiver_user": {}
    }
}
```

`WebhookEvent` reads them as `$id`, `$eventId`, `$type` (`event`), `$apiVersion`, `$createdAt`
(`occurred_at`) and `$data`.

- `event_id` is what happened. It is the same at every address told of it: act on it once. `$eventId` is null on a
  delivery that names none, so fall back to `$event->id`; `$createdAt` is null when `occurred_at` is not stated.
- `id` is this delivery. It stays the same when the delivery is tried again.
- `api_version` is the version `data` is written in, the one the destination keeps.

Answer with a `2xx` within 15 seconds. A delivery that gets anything else is tried again, five times in all
over about ten minutes. Deliveries can arrive out of order: compare `occurred_at`.

## Field reference

### Destination

| Field | Type | Description |
|-------|------|-------------|
| `type` | string | `webhook` or `slack` to write; `app` is read on an installed App's destination (see `EventDelivery\DestinationType`) |
| `destination_url` | string | Public HTTPS URL, required for `webhook` destinations; null on an `app` destination |
| `config` | array | Type-specific config, e.g. `['channel' => '#finance']` for Slack |
| `name` | string | Optional label; an `app` destination reads its App's name |
| `is_active` | boolean | Whether deliveries are sent (default: `true`) |
| `api_version` | string\|null | The version of the API a webhook's body is written in, such as `2026-12-30`. A new webhook keeps the version of the request that made it; send another on `update()` to move it. Null on `slack` |
| `events` | array | Subscriptions to create: `[{event, includes}]` |
| `recipient_key` | string | On `create()` and `rotateSecret()`: the key the secret is sealed to |
| `signing_secret` | string\|null | Answered by `create()` and `rotateSecret()` only, and only without a `recipient_key` |
| `sealed_signing_secret` | object\|null | The secret sealed to `recipient_key`, in the same two answers |
| `signing_secret_rotated_at` | string\|null | When the secret last changed |
| `organization_app_installation_id` | string\|null | The installation an `app` destination belongs to |

### Subscription object

| Field | Type | Description |
|-------|------|-------------|
| `event` | string | Event type (required) |
| `includes` | array | Related data to embed (optional) |

## Best practices

1. **Always verify signatures**: read every delivery through `fromRequest()`.
2. **Respond quickly**: return `200` fast and process asynchronously.
3. **Handle duplicates**: keep the `event_id` of what you handled and act on each once.
4. **Store the signing secret**: it is shown once, on creation, and again only by `rotateSecret()`.
5. **Inspect failures**: use `deliveries(['status' => ['failed']])` to debug.

## Related

- [Event Trails](event-trails.md): read-only audit history of changes
- [Integrations](../integrations.md): third-party integrations (Slack, Stripe)
- [Apps](apps.md): the installed Apps whose webhooks appear here as `app` destinations
- [Errors](../errors.md): the coded refusals a send can answer
