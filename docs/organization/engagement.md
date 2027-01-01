# Engagement

Marketing email to your contacts and prospects: lists of people described by rules, one-off emails,
sequences, and who asked not to be written to. Sequences and the evergreen emails they send need the Sales
Engagement pack, and `stops_on_reply` the Helpdesk pack.

## Lists

A list is a set of rules, never a set of names: whoever matches today is on it.

```php
<?php

use Enlivy\EnlivyClient;
use Enlivy\Enums\Engagement\ListAudiences;
use Enlivy\Enums\Engagement\ListMatches;

$client = new EnlivyClient([
    'api_key' => '1|your_token',
    'organization_id' => 'org_xxx',
]);

$rules = [
    'audience' => ListAudiences::ORGANIZATION_USERS->value,
    'match' => ListMatches::ALL->value,
    'rules' => [
        ['type' => 'person', 'field' => 'country_code', 'condition' => 'in', 'value' => ['RO', 'DE']],
        ['type' => 'has', 'relation' => 'invoices', 'filters' => ['status_group' => ['unpaid']]],
    ],
];

$preview = $client->engagementLists->preview($rules); // how many people, and a sample

$list = $client->engagementLists->create($rules + [
    'name_lang_map' => ['en' => 'Customers with open invoices'],
    'public_name_lang_map' => ['en' => 'Product news'], // the name people see where they unsubscribe
]);
```

## One-Off Emails

```php
<?php

use Enlivy\Enums\Engagement\EmailKinds;

$document = json_decode(file_get_contents('january-news.json'), true); // the email's blocks

$preview = $client->engagementEmails->preview(['document' => $document]); // rendered, or its issues

$email = $client->engagementEmails->create([
    'kind' => EmailKinds::ONE_OFF->value,
    'name' => 'January news',
    'document' => $document,
    'organization_engagement_list_ids' => ['org_englist_xxx'],
]);

$client->engagementEmails->testSend($email->id); // to your own address
$client->engagementEmails->send($email->id);     // now, or at its scheduled_at

// Who received, opened and clicked it
$clicked = $client->engagementEmails->recipients($email->id, ['clicked' => true]);
```

An email changes only while it is a draft. `cancel()` makes a scheduled one a draft again; one already
being sent stops there and reaches nobody else.

## Sequences

A sequence sends evergreen emails one after another to whoever enters its list. Each of its emails must be
`live` before the sequence can be.

```php
<?php

$sequence = $client->engagementSequences->create([
    'name' => 'Welcome',
    'organization_engagement_list_id' => 'org_englist_xxx',
    'stops_on_reply' => true,
    'steps' => [
        ['organization_engagement_email_id' => 'org_engemail_welcome', 'wait_minutes' => 0],
        ['organization_engagement_email_id' => 'org_engemail_tips', 'wait_minutes' => 4320],
    ],
]);

// People already on the list enter it only when you ask
$client->engagementSequences->update($sequence->id, ['status' => 'live', 'enroll_existing' => true]);

$people = $client->engagementSequences->enrollments($sequence->id, ['status' => 'active']);
```

## Opt-Outs

```php
<?php

$client->engagementOptOuts->create(['email' => 'ana@example.com']); // from everything

$client->engagementOptOuts->create([
    'email' => 'ana@example.com',
    'organization_engagement_list_id' => 'org_englist_xxx', // from this list only
]);
```

People manage their own from the link in each email, or in the customer portal, see
[Customer Portal](customer-portal.md#engagement-emails).

## Refusals

| Status | Code | Meaning |
|--------|------|---------|
| `409` | `engagement_email_locked` | it is no longer a draft; a scheduled one is changed after `cancel()` |
| `409` | `engagement_email_in_use`, `engagement_list_in_use` | a sequence or an email still uses it |
| `409` | `engagement_email_not_deletable` | an email that reached people stays |
| `409` | `engagement_sequence_not_ready` | what the sequence misses before it can be live |
| `409` | `engagement_sequence_replies_not_received` | `stops_on_reply` needs an inbox that receives the replies |
| `409` | `email_sending_not_connected` | connect the organization's email account first |
| `402` | `tenant_feature_required` | the pack named by `required_pack` is missing |

## Related

- [Message Deliveries](message-deliveries.md): what the provider reported for each email
- [Prospects](prospects.md)
- [Event Destinations](event-destinations.md): `engagement_email_recipient.clicked`, `engagement_opt_out.created`
