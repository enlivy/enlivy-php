# Errors

Every failed request throws an `Enlivy\Exception\ApiException` or one of its subclasses, chosen by
status. The exception keeps the status, the decoded body, the headers and the request's reference.

| Status | Exception |
|--------|-----------|
| `401` | `AuthenticationException` |
| `403` | `ForbiddenException` |
| `404` | `NotFoundException` |
| `422` | `ValidationException`, with `errors()` keyed by field when fields are wrong |
| `429` | `RateLimitException`, with `retryAfter()` in seconds |
| `5xx` | `ServerException` |
| anything else (`400`, `402`, `409`, `410`, `498`) | `ApiException` |
| an answer that is not what was asked for (a redirect, a page that is not JSON) | `ApiException`, with the answer's own status |

A connection that never reached the API throws `ApiConnectionException`; a call the SDK refuses before
sending (an unknown include, filter or client setting, a missing organization id, an id that would change the address of
the request, an empty array as `ids` on a list, an empty filter on a delete, a value a query cannot carry, an empty array beside a file) throws `InvalidArgumentException`.

All the API keys and tokens of one person together may read 300 times a minute and write 60 times a
minute, counted apart, so a loop of reads never blocks a save. Past either figure the API answers `429`
with `Retry-After`, which the SDK keeps when it [retries](#retries). A customer signed in to the Customer Portal
(`EnlivyPortalClient`) has 300 requests a minute, reads and writes together.

```php
<?php

use Enlivy\Exception\ApiException;
use Enlivy\Exception\ValidationException;

try {
    $client->invoices->create([
        'organization_receiver_user_id' => 'org_user_xxx',
        'organization_invoice_prefix_id' => 'org_invpfx_xxx',
        'status' => 'draft',
        'currency' => 'EUR',
        'payment_method' => 'bank_transfer',
        'line_items' => [
            ['name_lang_map' => ['en' => 'Consulting'], 'quantity' => 1, 'price' => 250.00, 'type' => 'service'],
        ],
    ]);
} catch (ValidationException $e) {
    $errors = $e->errors(); // ['field' => ['message']]
} catch (ApiException $e) {
    $e->getStatusCode();
    $e->getMessage();  // the API's message, written for a person in the request's language
    $e->getBody();     // the decoded body
    $e->getHeaders();
    $e->getRequestReference(); // what to quote to support, or null when nothing was answered
}
```

## Refusals

A refusal tells a client two things: whether asking again can help, and what to do instead. The
status answers the first, the refusal code the second.

- `422`: the input as sent is wrong. `errors()` names the fields when fields are wrong; it is empty when
  the request was refused for another reason, and then the code says which.
- `403`: the caller may not do this.
- `402`: the plan or its capacity does not cover it.
- `409`: the current state of the record or organization blocks it, in one of two ways below.
- `503`: something Enlivy depends on is unavailable; retry later.

A refusal the client should act on beyond showing its message carries `error` in the body:
`{message, error: {code, ...facts}}`. `code` is a stable snake_case name that is never renamed; the
facts are what a client needs to act. The SDK reads them on every `ApiException`:

| Method | Returns |
|--------|---------|
| `getRefusalCode()` | the `error.code`, or null when the answer carries none |
| `getFacts()` | everything under `error` except `code`, as an array |
| `isConflict()` | true for a `409` without a code |

### 409 has two kinds

A `409` **without a code** means the record moved since the caller read it: a stale revision, a
concurrent write, work already in flight, a uniqueness race after validation passed. Reread the record
and send again, once.

A `409` **with a code** means retrying cannot change the answer: setup is missing, a final state was
reached, the wrong browser is asking. Do what the code names first.

```php
<?php

use Enlivy\Exception\ApiException;

try {
    $client->invoices->update('org_inv_xxx', ['due_at' => '2027-02-15T00:00:00Z']);
} catch (ApiException $e) {
    if ($e->isConflict()) {
        $fresh = $client->invoices->retrieve('org_inv_xxx');
        // apply the changes to what the record is now, then send again
    }
}

try {
    $client->invoices->email('org_inv_xxx', [
        'send_to' => 'client@example.com',
        'message' => '<p>Your invoice is attached.</p>',
    ]);
} catch (ApiException $e) {
    if ($e->getRefusalCode() === 'email_sending_not_connected') {
        $facts = $e->getFacts(); // ['can_connect' => true]
        // connect the organization's email account first
    }
}
```

### Codes you will meet

| Status | Code | Facts | What to do |
|--------|------|-------|------------|
| `403` | `route_denied` | `denied_by` (`membership`, `scope`, `role`, `organization`, `first_party`), `required_abilities`, `required_scopes` | ask for the scopes or the role the facts name |
| `402` | `tenant_feature_required` | `required_pack`, `alternatives`, `metered_domain`, `used_this_period`, `limit`, `period_resets_at` | activate the pack in tenant billing |
| `402` | `tenant_capacity_required` | `required_addon`, `metered_domain`, `used_this_period`, `limit`, `period_resets_at` | add the capacity |
| `402` | `storage_limit_exceeded` | the quota reached | free storage or add capacity |
| `403` | `feature_pack_not_allowed_for_account_type` | `required_pack_any_of` | the account type cannot hold the pack |
| `409` | `email_sending_not_connected` | `can_connect` | connect the organization's email account; the `organizations` include `email_sending` answers the same check before a send |
| `409` | `sms_sending_not_connected`, `sms_country_not_routed`, `sms_recipient_invalid`, `sms_provider_refused` | `can_connect`; `country_code` where the country or the number is at fault; `error_category` and `provider_error_code` of `sms_provider_refused` | the text was not sent: connect an SMS account for that country, correct the number, or see [a number that opted out](organization/message-deliveries.md#suppressed-addresses) |
| `409` | `invoice_not_pushable`, `peppol_institution_not_connected`, `organization_tax_identifier_missing` | | an e-invoice push needs an issued Enlivy invoice, a connected network and the organization's tax identifier |
| `409` | `billing_schedule_already_cancelled`, `proposal_conversion_refreshed`, `oauth_client_has_no_secret`, `authenticator_app_exists` | `proposal_conversion_refreshed` carries the refreshed figures in `billed_conversion` | a final state was reached or the figures moved; show the way forward |
| `409` | `billing_schedule_not_pausable`, `billing_schedule_not_resumable`, `billing_schedule_not_cancellable`, `billing_schedule_coming_cycle_paid` | | the schedule's status, or a cycle already paid, does not allow `pause()`, `resume()` or `cancel()` |
| `409` | `billing_schedule_managed_by_provider` | `payment_provider` | a payment provider still charges the schedule: change it there, or [move it to Enlivy](organization/billing-schedules.md#moving-a-schedule-to-enlivy) first |
| `409` | `billing_schedule_migration_refused` | `payment_provider`, `blockers` | clear each blocker (`BillingSchedule\MigrationBlockers`), then migrate again |
| `409` | `organization_user_in_use` | `reason` (`has_agents`, `agent_parent_not_live`), `agent_organization_user_ids` | delete or move the agents under the contact first; an agent is restored only under a live contact |
| `409` | `ledger_refused` | `reason` (`Accounting\LedgerRefusalReasons`) | the books would break a rule: see [Accounting](organization/accounting.md#refusals) |
| `409` | `record_in_books` | `reason`, `locked_fields`, `way_forward` | the record's entry or tax return locks it; read the include `books` before a write |
| `409` | `return_file_refused` | `findings` | fix each finding, preview the return again |
| `409` | `return_file_filed` | | a filed return is corrected, never replaced |
| `422` | `api_version_unknown` | `api_versions`, the versions there are | state one of them: see [API Version](../README.md#api-version) |
| `422` | `idempotency_key_not_supported` | | send the call without its `idempotencyKey`: only [four creates](#retries) take one |
| `410` | `api_operation_retired` | | the version you state no longer has this operation: change to what replaced it, or state an older version that has it |
| `401` | `invalid_token` | | the OAuth access token is unknown, expired or withdrawn. A client with a refresh token renews it once by itself; otherwise ask the person to authorize again |
| `503` | `integration_not_configured` | | the server has no keys for that service |

Assets, cash registers and engagement answer codes of their own, listed on their pages.

A charge that did not go through throws `ApiException`, `402` or `409`, without a refusal code. Its outcome is in
`getBody()['meta']['charge_result']`, whose `error_code` may be `approval_required` (approve the invoice first), `part_paid` (a part-paid invoice is not
charged), `billing_schedule_managed_by_provider` or a card's own, such as `card_declined`. A refund that was refused is a
`402` with `getBody()['meta']['refund_result']`: see [Refund](organization/invoices.md#refund--issuance).

The codes an operation can answer are enumerated on its OpenAPI response. `meta` repeats some facts
for older readers; read `error` through `getFacts()`.

### OAuth token errors

The token endpoints answer their refusals in the OAuth shape, `{error, error_description}`, with
`400` or `401`: `invalid_client`, `invalid_grant`, `invalid_scope`, `authorization_pending`,
`slow_down`, `access_denied`, `expired_token`. Read them from `getBody()['error']`;
`getRefusalCode()` is null for these, since the OAuth `error` is a string, not a coded refusal.

A client that renews its token meets them as `AuthenticationException`: ask the person to authorize again. When the
token endpoint answers `429` or `5xx` instead, the call throws `RateLimitException` or `ServerException` and the refresh
token is kept: a `GET` is retried, and any other call can be sent again later.

## Retries

The SDK retries a connection failure and the answers `429`, `500`, `502`, `503` and `504`, up to
`max_retries` times (default `2`), with a longer wait each time:

- every `GET`, downloads included;
- a write only when it carries an `Idempotency-Key`. Four creates take one: `invoices->create()`,
  `receipts->create()`, `checkoutSessions->create()` and `accountingEntries->create()`. An empty or blank key,
  given as `idempotencyKey` or through `headers`, throws `InvalidArgumentException`;
- never `users->sendSummaryEmail()`, `authentication->logout()`, `misc->translate()` and
  `invoiceNetworkExchanges->pull()`, which are a `GET` and still act.

The same key with the same body answers the record the first request made, so a retry never makes a
second one. The same key with another body is a `422`. A key does not expire, so use one for one record, such as your
order's id. Any other call that carries a key is a `422`
`idempotency_key_not_supported`.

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
        ['name_lang_map' => ['en' => 'Consulting'], 'quantity' => 1, 'price' => 250.00, 'type' => 'service'],
    ],
], new RequestOptions(idempotencyKey: 'order-1042'));
```

When the API sends `Retry-After`, the SDK waits that long before each retry, so with the defaults a call may
hold your code for up to 60 seconds: twice 30. Set `max_retry_after` lower where that is too long, such as in a
web request. Past `max_retry_after` seconds (default `30`) the SDK does not wait: the exception reaches you at
once, and `RateLimitException::retryAfter()` says how long to wait. A `409` is never retried by the SDK: decide with `isConflict()`.
