# Enlivy PHP SDK

[![CI](https://github.com/enlivy/enlivy-php/actions/workflows/ci.yml/badge.svg)](https://github.com/enlivy/enlivy-php/actions/workflows/ci.yml)
[![Latest Version](https://img.shields.io/packagist/v/enlivy/enlivy-php.svg)](https://packagist.org/packages/enlivy/enlivy-php)
[![License: MIT](https://img.shields.io/badge/License-MIT-blue.svg)](LICENSE)

Official PHP client library for the [Enlivy API](https://enlivy.com). Follows
[Semantic Versioning](https://semver.org/); breaking changes to
[what you can build on](#what-you-can-build-on) ship only in major versions, with
migration notes in [UPGRADING.md](UPGRADING.md).

Writing code with an AI assistant? Have it read [docs/for-ai-assistants.md](docs/for-ai-assistants.md) first: how a call
is shaped, our words beside those of other libraries, and the usual mistakes.

## Requirements

- PHP 8.3+
- `ext-curl`, `ext-json`, `ext-mbstring`

## Installation

```bash
composer require enlivy/enlivy-php
```

## Quick Start

```php
$client = new \Enlivy\EnlivyClient([
    'api_key' => '1|your_api_token',
    'organization_id' => 'org_xxx',
]);

// List invoices
$invoices = $client->invoices->list(['limit' => 25]);

foreach ($invoices as $invoice) {
    echo $invoice->id . "\n";
}

// Create a draft. Its number comes later, from the prefix: one of $client->invoicePrefixes->list()
$invoice = $client->invoices->create([
    'organization_receiver_user_id' => 'org_user_xxx',
    'organization_invoice_prefix_id' => 'org_invpfx_xxx',
    'status' => 'draft',
    'currency' => 'EUR',
    'issued_at' => gmdate('Y-m-d\TH:i:s\Z'),
    'payment_method' => 'bank_transfer',
    'delivery_method' => 'email',
    'line_items' => [
        [
            'name_lang_map' => ['en' => 'Consulting Services'],
            'quantity' => 10,
            'price' => 100.00,
            'type' => 'service',
            'organization_tax_class_id' => 'org_tax_class_xxx', // without one the line carries no tax
        ],
    ],
]);

// Issue it: now it has its number
$invoice = $client->invoices->update($invoice->id, ['status' => 'pending']);
echo "{$invoice->formatted_number}: {$invoice->total} {$invoice->currency}\n"; // such as INV00042: 1190 EUR

// Email it to the customer. Enlivy sets the status `sent_email` once it is sent.
// Without an email account connected in Enlivy this is a 409 that throws ApiException
$client->invoices->email($invoice->id, ['message' => 'Please find your invoice attached.']);

// Retrieve with related data
$invoice = $client->invoices->retrieve('org_inv_xxx', [
    'include' => ['sender_user', 'receiver_user', 'line_items'],
]);

// Delete
$client->invoices->delete('org_inv_yyy');
```

Each step is explained in [From Draft to Sent](docs/organization/invoices.md#from-draft-to-sent). See also
[Finding the Tax Class to Use](docs/organization/taxes.md#finding-the-tax-class-to-use) and
[Is an Email Account Connected?](docs/organization/invoices.md#is-an-email-account-connected)

## Configuration

```php
// Per-client configuration
$client = new \Enlivy\EnlivyClient([
    'api_key' => '1|your_token',
    'organization_id' => 'org_xxx',
    'api_base' => 'https://api.enlivy.com',
    'timeout' => 30,
    'max_retries' => 2,
]);

// Or global configuration
\Enlivy\Enlivy::setApiKey('1|your_token');
\Enlivy\Enlivy::setOrganizationId('org_xxx');
$client = new \Enlivy\EnlivyClient();
```

A setting the client does not know throws `InvalidArgumentException`, which names it and, when one is close,
the one you meant.

## Documentation

Detailed guides with code examples for every feature:

### Getting Started

| Guide | Description |
|-------|-------------|
| [Authentication](docs/authentication.md) | API keys, OAuth client credentials, global config |
| [OAuth Server](docs/oauth.md) | OAuth 2.0 server for third-party app integrations |
| [Includes (Eager Loading)](docs/includes.md) | Load related resources in a single request |
| [Filters](docs/filters.md) | Search, sort, paginate, and filter list endpoints |
| [Enums](docs/enums.md) | Every fixed set of values the API takes and answers |
| [Errors](docs/errors.md) | Exceptions by status, refusal codes and their facts, the two kinds of 409 |
| [Sandboxes](docs/sandboxes.md) | Mirror an organization to test against. No money moves, but emails and texts to the live organization's contacts are really sent |

### Billing & Invoicing

| Guide | Description |
|-------|-------------|
| [Invoices](docs/organization/invoices.md) | Create, send, charge, and chase invoices, including scheduled payment reminders |
| [Receipts](docs/organization/receipts.md) | Receipt management and tracking |
| [Billing Packages](docs/organization/billing-packages.md) | Reusable billing templates with payment plans |
| [Billing Schedules](docs/organization/billing-schedules.md) | Subscriptions: create, change the price, pause, cancel, and the first charge |
| [Checkout Sessions](docs/organization/checkout-sessions.md) | Open a checkout for a customer from your server, paid by card or transfer, ending as a billing schedule |
| [Proposals](docs/organization/proposals.md) | Send proposals to prospects and customers |
| [Products](docs/organization/products.md) | Product and service catalog |
| [Taxes](docs/organization/taxes.md) | Tax classes and rates, registrations, the tax-event subledger, filing periods, return files and their checks |

### CRM & Sales

| Guide | Description |
|-------|-------------|
| [Prospects](docs/organization/prospects.md) | Sales pipeline, lead tracking, and CRM |
| [Organization Users](docs/organization/users.md) | Customers, employees, and roles |
| [Tenant Billing](docs/organization/tenant-billing.md) | Your own Enlivy plan: packs, add-ons, trials and invoices |
| [Blocked Identifiers](docs/organization/blocked-identifiers.md) | Keep an email, domain, or phone number out of your organization |
| [Projects](docs/organization/projects.md) | Projects and team members |
| [Portal Access](docs/organization/portal-access.md) | Project roles, access grants and resource bundles for the customer portal |
| [Tasks](docs/organization/tasks.md) | Tasks on a board of typed stages, with assignees, links, comments, and a feed |
| [Engagement](docs/organization/engagement.md) | Marketing lists, one-off emails, sequences and opt-outs |

### Support

| Guide | Description |
|-------|-------------|
| [Helpdesk](docs/organization/helpdesk.md) | Inboxes, conversations, teammates, inbound mail, and the widget's visitors |
| [Embedded Support](docs/embedded-support.md) | Put an authenticated support chat on your own application |

### Payroll

| Guide | Description |
|-------|-------------|
| [Payroll](docs/organization/payroll.md) | Employments, working-time terms and days, month attestation, and typed payslip lines |

### Contracts

| Guide | Description |
|-------|-------------|
| [Contracts](docs/organization/contracts.md) | Contract management, e-signatures, templates, and what references a contract |

### Banking

| Guide | Description |
|-------|-------------|
| [Bank Accounts](docs/organization/bank-accounts.md) | Bank accounts, transactions, and reconciliation |

### Accounting & Assets

| Guide | Description |
|-------|-------------|
| [Accounting](docs/organization/accounting.md) | The books: fiscal years, entries, months prepared and closed, opening balances, statements and kept books |
| [Assets](docs/organization/assets.md) | Things kept, used or sold, the papers that move them, and counts |
| [Cash Registers](docs/organization/cash-registers.md) | A shop's registers and their Z reports |

### Content & Reports

| Guide | Description |
|-------|-------------|
| [Reports](docs/organization/reports.md) | Dynamic reports with custom schemas |
| [Tags](docs/organization/tags.md) | Find, create and use the tags every record takes |
| [Files](docs/organization/files.md) | File uploads and attachments |
| [Data Imports](docs/organization/data-imports.md) | Bulk-load products, users, prospects, and transactions from CSV |
| [Trash](docs/organization/trashed-items.md) | See what soft-deleted records are still held, and empty them early |

### Integrations

| Guide | Description |
|-------|-------------|
| [Apps](docs/organization/apps.md) | Install your own App in an organization, or ask one to; what an installed App leaves behind |
| [Developer Apps](docs/developer-apps.md) | Register, revise and publish your own App, its OAuth clients and secrets, and the drafts an agent makes |
| [Event Destinations](docs/organization/event-destinations.md) | Real-time event delivery (webhooks, Slack), received and verified in one step with `WebhookEvent::fromRequest()` |
| [Event Trails](docs/organization/event-trails.md) | Read-only audit history of invoices, receipts, billing schedules, users, tasks, the books, and more |
| [Message Deliveries](docs/organization/message-deliveries.md) | What the provider reported for each email and text, and suppressed addresses |
| [Customer Portal](docs/organization/customer-portal.md) | Client-facing portal for invoices, contracts, and proposals |
| [Integrations](docs/integrations.md) | Stripe, ANAF, and other third-party services |
| [AI Agents](docs/ai-agents.md) | AI-powered automation |

## Error Handling

```php
use Enlivy\Exception\{
    ValidationException,
    NotFoundException,
    AuthenticationException,
    RateLimitException,
};

try {
    $invoice = $client->invoices->retrieve('org_inv_xxx');
} catch (ValidationException $e) {
    $errors = $e->errors(); // ['field' => ['error message']]
} catch (NotFoundException $e) {
    // 404
} catch (AuthenticationException $e) {
    // 401
} catch (RateLimitException $e) {
    $retryAfter = $e->retryAfter(); // seconds
}
```

A refusal the client should act on carries a stable code and its facts, readable on every exception:
`getRefusalCode()` (`route_denied`, `tenant_feature_required`, `email_sending_not_connected`, …),
`getFacts()` and `isConflict()` (a `409` without a code: reread the record and retry once).
`getRequestReference()` is what to quote to support about the call.
See [Errors](docs/errors.md).

## Pagination

```php
$invoices = $client->invoices->list(['page' => 1, 'limit' => 25]);

echo "Page " . $invoices->getCurrentPage() . " of " . $invoices->getTotalPages();

foreach ($invoices as $invoice) {
    echo $invoice->id;
}

// Or iterate every item across all pages; follow-up pages are fetched lazily
foreach ($invoices->autoPagingIterator() as $invoice) {
    echo $invoice->id;
}
```

## Request Options

Every service method accepts an optional `RequestOptions` as its last argument:

```php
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
], new RequestOptions(
    organizationId: 'org_other',      // per-request organization override
    idempotencyKey: 'order-1042',     // on the four creates that take one, see Retries
    locale: 'ro',                     // Accept-Language for localized fields
    timeout: 60,                      // per-request timeout (seconds)
    headers: ['X-Custom' => 'value'], // extra headers
));
```

## API Version

The API has dated versions. Every request states the version this release was
written for (`Enlivy::API_VERSION`, sent as `Enlivy-Version`), so what your code
reads does not change until you upgrade the SDK. To choose another:

```php
use Enlivy\Util\RequestOptions;

// For one client
$client = new \Enlivy\EnlivyClient([
    'api_key' => '1|your_token',
    'organization_id' => 'org_xxx',
    'api_version' => '2026-12-30',
]);

// For every client
\Enlivy\Enlivy::setApiVersion('2026-12-30');

// For one request
$client->invoices->list([], new RequestOptions(headers: ['Enlivy-Version' => '2026-12-30']));
```

An answer names the version it is written in, and whether its operation is
`stable` or `preview`. What a preview operation takes and answers may still change within a version:

```php
$invoice = $client->invoices->retrieve('org_inv_xxx');
$response = $invoice->lastResponse();

$response?->getHeader('Enlivy-Version');   // 2026-12-30
$response?->getHeader('Enlivy-Stability'); // stable, preview, or null when not stated
```

`$client->discovery->versions()` lists the versions the API answers. A version
that does not exist is refused with `api_version_unknown`: see [Errors](docs/errors.md).

## Retries

A connection failure and the answers `429`, `500`, `502`, `503` and `504` are
retried, with a longer wait each time. This covers every `GET`, downloads
included, and a write only when it carries an `Idempotency-Key`. Four creates
take the key: `invoices->create()`, `receipts->create()`,
`checkoutSessions->create()` and `accountingEntries->create()`. The same key with
the same body answers the record the first request made, and a key does not
expire. On any other call the
API refuses the key with `422` `idempotency_key_not_supported`.

Four calls are a `GET` and still act, so they are never retried:
`users->sendSummaryEmail()`, `authentication->logout()`, `misc->translate()` and
`invoiceNetworkExchanges->pull()`.

`Retry-After` is kept when the API sends one. When it asks for more than
`max_retry_after` seconds (default `30`), the call is not retried and the
exception reaches you at once. With the defaults a call may wait for up to 60
seconds, twice 30: lower `max_retry_after` where that is too long.

Set `max_retries` (default `2`, `0` disables) and `max_retry_after` on the client,
or `Enlivy::setMaxNetworkRetries()` and `Enlivy::setMaxRetryAfter()` for every
client.

## Calls the SDK Refuses

Some calls would do something else than they say, so they throw
`InvalidArgumentException` and are never sent:

- an id or another value of the address that is empty, is `.` or `..`, or holds
  `/`, `\`, `?`, `#` or a control character, plain or encoded, a space (write
  `%20`) or a stray `%`. Every other character is sent, encoded where the
  address needs it;
- an empty array or collection as `ids` on a list, which would answer every
  record. An empty text is sent as you give it, as before; what it answers
  depends on the list, so skip the call when nothing is selected;
- an empty, blank or `null` parameter on a delete, which would delete more than
  you asked;
- any key but `entities` and `organization_id` on `trashedItems->purge()`, and
  any but `organization_engagement_list_id` and `organization_id` on
  `engagementOptOuts->delete()`;
- an idempotency key that is empty or blank, also one given through `headers`;
- a value a query cannot carry, such as a date object, a closure or a record of
  the SDK. Format a date as the filter takes it, `$date->format('Y-m-d')`, and
  pass a record's id;
- an `SplFileInfo`, such as a framework's uploaded file. Pass
  `new \CURLFile($path, $mimeType, $originalName)`;
- an empty array beside a file, which an upload has no way to write. Send it in a
  call without the file. A `null` beside a file is sent, and clears the field.

## Response Metadata

Every record the SDK returns carries the raw response it was read from via
`lastResponse()`: the status code, the headers and the decoded body. A `list()`
answers its `meta` with `getMeta()` instead. Reach for `lastResponse()` when an
endpoint returns data alongside the resource in `meta`, such as the
inline first-charge result on a newly created billing schedule:

```php
$schedule = $client->billingSchedules->fromBillingPackage([
    'organization_billing_package_id' => 'org_bp_xxx',
    'organization_sender_user_id' => 'org_user_owner',
    'organization_receiver_user_id' => 'org_user_customer',
    'status' => 'active',
]);

$response = $schedule->lastResponse();
$response?->statusCode;                 // 201
$response?->getHeader('X-Request-Id');
$response?->json['meta']['charge_result'] ?? null;
```

## Downloads

A download answers the file. Used as text it is the contents, and it keeps what
the API said of it. A data export is the exception: it answers a link.

```php
$pdf = $client->invoices->download('org_inv_xxx');

file_put_contents('invoice.pdf', $pdf);

$pdf->contents;         // the contents as a string
$pdf->name;             // the name the API gave the file, or null
$pdf->contentType;      // application/pdf, or null when not stated
$pdf->requestReference; // to quote to support
```

In Laravel, `return response($pdf)->header('Content-Type', 'application/pdf')`
sends the file. Pass `->contents` where a real string is asked for, such as an
email's `attachData()`, and in JSON.

`name` holds no directory. It may come from whoever sent the file, as with a
helpdesk attachment: it can have any ending and can match a file already there. So
save under a name of your own, or in a folder no web server serves.

## API Discovery

The SDK includes a discovery service for programmatic API introspection:

```php
// List all available API resources
$resources = $client->discovery->list();

// Get detailed metadata for a specific resource
$invoiceSpec = $client->discovery->resource('organization_invoices');

// The App builder: an index, then one section or schema at a time
$appsIndex = $client->discovery->apps();
$manifest = $client->discovery->appsSection('manifest');
$sealed = $client->discovery->appsSchema('sealed_secret');

// An area explained the same way: accounting, assets, cash-registers, invoices
$books = $client->discovery->topic('accounting');
$month = $client->discovery->topicSection('accounting', 'month');
```

## Key Concepts

### Multilingual Fields

Most text fields use `_lang_map` for multilingual support:

```php
$client->products->create([
    'type' => 'service',
    'name_lang_map' => [
        'en' => 'Consulting Services',
        'ro' => 'Servicii de Consultanta',
    ],
    'price_map' => ['EUR' => 100.00],
]);
```

A map in an answer is read by key, looped over and counted. It is an
`EnlivyObject`, or an empty array when nothing is in it, so for an array function
pass `iterator_to_array($map)`:

```php
$product = $client->products->retrieve('org_prod_xxx');

echo $product->name_lang_map['en'] ?? '';

foreach ($product->name_lang_map ?? [] as $language => $name) {
    echo "{$language}: {$name}\n";
}
```

### ID Prefixes

All IDs use prefixes to identify the resource type:

| Prefix | Resource |
|--------|----------|
| `org_` | Organization |
| `org_user_` | Organization User |
| `org_inv_` | Invoice |
| `org_cont_` | Contract |
| `org_pros_` | Prospect |
| `org_proj_` | Project |
| `org_prod_` | Product |
| `org_prop_` | Proposal |

## What You Can Build On

A breaking change to these ships only in a major version:

- the clients `EnlivyClient` and `EnlivyPortalClient`, their settings,
  `EnlivyClientInterface` as a type for either, and `Enlivy`;
- the services, with the name and the signature of every method, the records, the
  enums and the exceptions, and `EnlivyObject`, which every record is;
- `RequestOptions`, `Collection`, `ReorderedCollection`, `DownloadedFile` and
  `CheckoutEmbed`;
- `WebhookEvent` and `WebhookSignature`;
- `HttpClientInterface`, with `HttpRequest`, `ApiResponse` and `CurlClient`: give
  a client of your own as `http_client` to add a proxy, a log or a test double.

Outside this promise, and free to change in any release:

- what is marked `@internal`;
- what a `preview` operation takes and answers, and a field, an include or a
  webhook event the API marks as `preview`. The method that calls it keeps its
  name and signature;
- what an operation the API's OpenAPI document does not list takes and answers,
  such as those of the [developer Apps](docs/developer-apps.md).

Most operations are `preview` today, and so is every one `EnlivyPortalClient`
calls. To tell them apart, read `x-stability` on the operation in the
[OpenAPI document](https://api.enlivy.com/openapi), or the header
`Enlivy-Stability` on an answer: see [API Version](#api-version).

Services and records are made by a client and are not meant to be extended.
`BaseEnlivyClient` is only what `EnlivyClient` extends, and `ApiResource` what the
records extend.

A client of your own changes a request with `$request->withHeader($name, $value)`.
Never build a new `HttpRequest` from its parts, or what a later release adds is
lost. It throws `ApiConnectionException` when there is no answer, or only a part of
one, and nothing else.

For an operation or a parameter the SDK does not cover yet, both clients have
`rawRequest()`. It signs in, states the version, retries and throws as every call
does, and answers the `ApiResponse`:

```php
$answer = $client->rawRequest('GET', '/organizations/org_xxx/invoices', ['limit' => 5]);

$answer->json['data'];
```

It answers JSON alone: a file or a page throws `ApiException`. The path is the
whole one after the API's address, so `RequestOptions(organizationId:)` has no
effect on it. A path with `.` or `..` between its slashes is refused. Any other id
is yours to check before you put it there.

## Testing

```bash
composer test    # Unit tests
composer stan    # Static analysis
```

## License

MIT License. See [LICENSE](LICENSE) for details.

## Support

- [API Documentation](https://docs.enlivy.com/api)
- [Issues](https://github.com/enlivy/enlivy-php/issues)
