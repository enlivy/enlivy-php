# Message Deliveries

Every email and text the organization sent, one row for each address or number, with what its provider
reported.

```php
<?php

use Enlivy\EnlivyClient;
use Enlivy\Enums\MessageDelivery\MessageChannels;
use Enlivy\Enums\MessageDelivery\MessageDeliveryStatuses;

$client = new EnlivyClient([
    'api_key' => '1|your_token',
    'organization_id' => 'org_xxx',
]);

$bounced = $client->messageDeliveries->list([
    'channel' => MessageChannels::EMAIL->value,
    'status' => MessageDeliveryStatuses::BOUNCED->value,
]);

foreach ($bounced as $delivery) {
    echo "{$delivery->recipient}: {$delivery->error_category}\n";
}
```

The notification logs carry their own deliveries with the include `message_deliveries`:

```php
<?php

$logs = $client->invoiceNotificationLogs->list([
    'organization_invoice_id' => 'org_inv_xxx',
    'include' => ['message_deliveries'],
]);
```

## Suppressed Addresses

An address that bounced or complained, and a number that opted out, is no longer written to: what would have
been sent is kept as a delivery with the status `suppressed`. What the call answers depends on what it sends:

| What is sent | The call |
|--------------|----------|
| An email | Answers as usual |
| A text you ask for: `contractSignatures->send()` with `method` `sms` | Throws `ApiException`, a `409` `sms_provider_refused` whose fact `error_category` is `recipient_opted_out`. The signature stays `pending` |
| A text Enlivy chooses: `contractSignatures->send()` without a `method`, to a party with a phone number alone | Answers as usual, and the signature becomes `sent` |
| The text beside a payment reminder | There is no call: the reminder's email goes out without it |

A suppression's `reason` is `bounced`, `complained` or `opted_out`. Remove it once the reason is gone:

```php
<?php

$suppressed = $client->messageSuppressions->list(['recipient' => 'ana@example.com']);

$client->messageSuppressions->delete($suppressed->data[0]->id);
```

## Related

- [Engagement](engagement.md)
- [Invoices](invoices.md#what-has-already-been-sent)
