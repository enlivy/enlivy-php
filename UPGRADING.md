# Upgrading

What to change on your side to reach 6.0.0. [Older versions](#coming-from-an-older-version) come last. What is new is in
the [changelog](CHANGELOG.md).

# From 5.0.0 to 6.0.0

```bash
composer require enlivy/enlivy-php:^6.0
```

Every client, service, record, enum and exception keeps its name, and so does every service method but
[`storeBody()`](#removed-and-internal). They keep their parameters too, but for `users->sendSummaryEmail()` and
`frontend->all()`, which [take `$params` before the `RequestOptions`](#other-calls-that-answer-differently), and 25 that now
[need their `$params`](#the-fields-of-a-call). `file_put_contents($path, $pdf)` and `echo $pdf` work as before. These can
reach your code:

- what the API changed [on 30 December 2026](#what-the-api-changed-on-30-december-2026)
- a download, which answers an object: [Downloads](#downloads)
- a `delete()` or a `restore()` whose answer you read or type: [Deletes and restores](#deletes-and-restores)
- an action, such as `invoices->email()`, whose answer you type as the record: [Other calls](#other-calls-that-answer-differently)
- an HTTP client of your own, given as `http_client`: [Your own HTTP client](#your-own-http-client)
- a class of yours that implements `EnlivyClientInterface`, which now needs `rawRequest()`
- a client's own [credentials](#credentials), which now go before the global ones: a call may act as another person
- a static analysis of your code, which now knows [the fields of a call](#the-fields-of-a-call)
- a longer wait when the API sends `Retry-After`, up to 60 seconds a call: [`max_retry_after`](#other-calls-that-answer-differently)
- what the SDK now refuses

6.0.0 throws `InvalidArgumentException` for each of these:

- a setting the client does not know, such as `max_network_retries`: on a client it is `max_retries`. 5.0.0 ignored it
- a key `Enlivy::configure()` does not know. When your config file holds keys of your own, take them out first:
  `Enlivy::configure(Arr::except(config('enlivy'), ['webhook_secret']))` in Laravel, or keep them in another file
- the filter `status` on `organizationUsers->list()`, which the API never read
- a filter the API does not take, now on every list: those of `EnlivyPortalClient`, `userApps`, `trashedItems` and the
  settings, and `eventTrails()`, `importList()`, `connections()`, `deliveries()`, `listRevisions()`, `tasks->board()`
  and the like, which 5.0.0 did not check. The global filters (`q`, `q_in`, `ids`, `order_by`, `order`, `page`,
  `per_page`, `limit`, `deleted` and `tag_ids`) are still sent from every list, also from one that does not read them
- `organization_user_id` on the portal's `invoices`, `receipts`, `contracts`, `payslips` and `networkExchanges`: the API
  always uses the person who is signed in
- an empty array beside a file, which 5.0.0 left out: send it in a call without the file
- an empty array or collection as `ids` on a list; an empty text is sent as you give it, as before
- an empty, blank or `null` parameter on a delete, also where the API takes a `null` for it: leave it out
- any key but `entities` and `organization_id` on `trashedItems->purge()`, and any but
  `organization_engagement_list_id` and `organization_id` on `engagementOptOuts->delete()`
- an id that is empty or would change the address of the request
- an empty or blank idempotency key, also one given through `headers`
- a value a query cannot carry, such as a date object, a record of the SDK or an `SplFileInfo`
- a null or an array inside the list given as `include`
- an `include` the API does not take, now on every method that takes one, the customer portal's included
- a body that holds an `SplFileInfo`, holds itself, or holds a generator that was read before
- an `api_base` that is no `http` or `https` address, or has a query or a fragment
- a client with nothing to sign in with, because its config names a credential as `null`
- a client read back from a cache or a queue (`unserialize()`), when it is used: it worked on 5.0.0, and now carries no
  credentials, so create a new client
- a webhook checked with an empty, blank or incomplete secret, and a webhook body with no `id` or no `event`,
  or one that cannot be read, where 5.0.0 threw `JsonException` or `TypeError`
- the include `eu_consumer_rates` anywhere but on `taxClasses->retrieve()`
- a header whose name or value holds a line break or a null byte, whose name is no header name, or whose value is a list

Most of these did something else than the code said. A redirect, an empty download, or an answer that is not what was
asked for throws another exception, `ApiException`. The details are below.

## What the API changed on 30 December 2026

This reaches you on any release of the SDK, 5.0.0 included, since the SDK hands on what the API answers.

| Before | Now |
|---|---|
| Some amounts, rates and quantities were text (`"1190.00"`) | JSON numbers, [listed below](#the-amounts-that-became-numbers). A strict comparison with a text no longer matches |
| `contractStatuses->reorder(['organization_contract_ids' => […]])` | `contractStatuses->reorder(['organization_contract_status_ids' => […]])`, every status of the order |
| `prospectStages->reorder(['ids' => […]])` | `prospectStages->reorder(['organization_prospect_stage_ids' => […], 'number_from' => 1])`; `number_from` is optional |
| An `Idempotency-Key` on any write was let through | `422` `idempotency_key_not_supported`, except on the four creates that take one: `invoices`, `receipts`, `checkoutSessions` and `accountingEntries`. A read and the customer portal leave the header unread |
| A date and time could come in more than one form | One form, `2026-12-28T10:11:12Z` |
| A list let some wrong inputs through | `422`: `limit` and `page` start at 1, `deleted` is `-1`, `0` or `1`, `order` is `asc` or `desc`, `q` holds up to 255 characters. An unknown `order_by` is ignored |
| A webhook's signing secret had no prefix | A new one starts with `whsec_`; an older one keeps its form. Pass it as it is shown |
| A webhook carried `id`, the delivery | It also carries `api_version`, the version it is written in, and `event_id`, what happened. Act once per `event_id`, or per `id` on a delivery without one |
| A file's `is_public` was `0` or `1` | `true` or `false`. A strict comparison with a number no longer matches |

### The amounts that became numbers

In the answers and in the webhooks that carry these records:

| Record | Fields |
|---|---|
| Checkout session | `priced_sub_total`, `priced_tax_total`, `priced_total`; every amount, rate and quantity inside `priced_lines`, `priced_terms` and `renewal` |
| `misc->calculateBillingPackagePrice()` | `sub_total`, `tax_total`, `total`; every amount, rate and quantity inside `lines`, `taxes`, `conversion`, `renewal` and `payments` |
| `misc->determineTaxTreatment()` | `rate` in `taxes` |
| Billing package | `currency_conversion_fee`; a payment plan line's `quantity`, `price` and `discount`; `price` and `discount` in a term item's `prices`; `min_quantity`, `price` and `discount_percent` in `quantity_price_tiers` |
| Proposal | `sub_total`, `discount`, `total`, `currency_conversion_fee`, `billed_conversion.amount`; a payment line's `quantity`, `price`, `discount` and `sub_total` |
| Invoice | In `taxes`: `taxable_amount`, `amount`, `rate`, `deduction_rate`. The `rate` in the includes `settlement`, `organization_currency_value` and `tax_treatment`, and the amounts of `tax_threshold` |
| Receipt | `amount` in `taxes` |
| Bank account, bank transaction | `balance`; `settled_amount` of a connection; `exchange_rate` and `instructedAmount.amount` in `currency_conversion_information` |
| Product | The prices in `price_map` |
| Prospect | `budget`; in the customer portal it is still text |
| Tax class | `limit`, `accumulated` and `percentage` in the `threshold` of `eu_consumer_rates` |

Still text, among others: the amounts of payslips, tax events, tax filing payments, the books and cash register reports,
the credits a tax filing period carries, the hours of working time, asset quantities, and the money of
`organizationUsers->summaryOverview()` and of `analytics->unpaidInvoiceTotals()`.

## What the SDK changes in 6.0.0

### The fields of a call

The PHPDoc of every method states the fields the API takes, which ones it requires and the values they allow. Nothing
about it runs: PHPStan, Psalm and your editor read it, and may now report a call that was wrong before.

PHPStan reports an array built elsewhere when it cannot tell that its keys and values fit. What you see depends on the
level you run:

| From level | What is reported |
|---|---|
| 5 | `array<string, string>` or `array<string, int>`, such as a form post or a row of a CSV file, given as `$params`: some fields take another type |
| 7 | `array<string, mixed>` or `array` given to a call with required fields, also spread into one (`...$row`), since a required key may be missing; a plain `string` where a field takes a few values, such as `status` |
| 9 | `array<string, mixed>` given to any other call, and `array<int, array<string, mixed>>` as the rows of a field, such as `line_items` |

Build the array with its keys, and make a text that names a value into its enum:

```php
/** @var array{customer: string, status: string, currency: string} $form */
/** @var list<array{product: string, quantity: int}> $cart */
$invoice = $client->invoices->create([
    'organization_receiver_user_id' => $form['customer'],
    'status' => \Enlivy\Enums\Invoice\Statuses::from($form['status']),
    'currency' => $form['currency'],
    'payment_method' => 'bank_transfer',
    'line_items' => array_map(
        static fn(array $line): array => ['organization_product_id' => $line['product'], 'quantity' => $line['quantity']],
        $cart,
    ),
]);
```

`$params` no longer has a default where the API always requires a field, so a call without it is an
`ArgumentCountError`, where the API answered `422`:

| Service | Methods |
|---|---|
| `accountingBooks` | `trialBalance()`, `journal()`, `generalLedger()`, `accountStatement()`, `moneyJournal()`, `partnerBalances()`, `partnerStatement()`, `inventoryRegister()`, `financialStatements()`, `goodsCard()`, `goodsBalance()` |
| `accountingBookFiles` | `delete()` |
| `analytics` | `cashflowByType()`, `bankTransactionsByType()`, `billingSchedulesByType()`, `invoicesByType()`, `payslipsByType()`, `prospectsByType()`, `receiptsByType()` |
| `assetMovements` | `pending()` |
| `invoiceNetworkExchanges` | `pull()` |
| `serviceIntegration` | `slackTest()` |
| `taxFilings` | `reconciliations()` |
| `userRoleAbilities` | `delete()` |
| `proposals`, on `EnlivyPortalClient` | `confirmPayment()` |

### Downloads

Every method that answered a file as a string answers an `Enlivy\DownloadedFile`: `download()`, `receipts->pdf()`,
`downloadPdf()`, `downloadSignature()`, `downloadEvidence()`, `downloadStatementsForMonth()`, `downloadHandover()` and
`downloadFilingReceipt()`, on both clients. `dataExports->download()` still answers a record with a `url`.

```php
$pdf = $client->invoices->download('org_inv_xxx');

file_put_contents('invoice.pdf', $pdf); // as before
echo $pdf;                              // as before

$pdf->contents;         // the string 5.0.0 answered
$pdf->name;             // the file name the API gave, or null; save under a name of your own
$pdf->contentType;      // such as application/pdf, or null
$pdf->requestReference; // to quote to support, or null
```

Read `->contents` wherever your code needs a real string:

| Where | What happens without it |
|---|---|
| A parameter, a property or a return typed `string` in a file with `strict_types=1`, such as `strlen($pdf)` or `base64_encode($pdf)` | `TypeError` |
| `is_string($pdf)` | False. A library that checks it refuses the file |
| `attachData($pdf, …)` in a Laravel mail, `attach($pdf, …)` of Symfony Mailer | `TypeError`, in Laravel when the mail is sent. Write `attachData($pdf->contents, 'invoice.pdf')` |
| `json_encode($pdf)`, `response()->json()`, and the file as a value in the body of another call | An object of its four properties, where 5.0.0 gave the text; `json_encode()` is still `false` for a file that is no UTF-8 text, such as a PDF |
| `$pdf === ''`, `empty($pdf)`, `!$pdf`, `if ($pdf)` | A file is never empty and always true. A download with no contents throws `ApiException` |
| `$pdf[0]` | `Error` |
| A file you cache | The object is stored. Laravel 13 with `cache.serializable_classes` set to `false` gives back an incomplete class: store `->contents` |
| A class of yours that extends a service and overrides a download with the return type `string` | A fatal error: declare `Enlivy\DownloadedFile` |

`response($pdf)` in Laravel, a route that returns the file, and the file as a value in a query or beside an upload still
give its text.

### Deletes and restores

The API answers a delete and most restores with `{"status": "ok"}`. 5.0.0 stated the record and gave one with every
field empty. Now they answer an `EnlivyObject`: read `$answer['status']`. `->status` still works, but static analysis does
not know it.

- A property, a parameter or a return typed with the record, such as `Invoice`, throws a `TypeError`: do not keep the
  answer. After a `restore()` read the record with `retrieve()`.
- A class of yours that extends a service and overrides one of them declares `Enlivy\EnlivyObject`.
- `accountingBookFiles->delete()`, `messageSuppressions->delete()` and the restores that answer the record still do.

### Maps and records

`name_lang_map`, `price_map` and every other map was stated as an `array` and is an `EnlivyObject`, or an empty array
when nothing is in it. Reading by key works as before. A `foreach` over one, which ran zero times, now gives its
entries, and `count()` its number. For an array function write `iterator_to_array($map)`.

A record can be looped over too, so code that asks `is_iterable()` now takes it for a list. In Laravel
`collect($record)` holds the records inside it as they are, where it held arrays: write `collect($record->toArray())`.

### Static analysis

PHPStan and Psalm read the stated types, and several are now what the API answers: a map is `EnlivyObject|array{}`, a field
that may be null says so, `created_at` and `updated_at` among them, a list and a `reorder()` state their records, and
`$object`, which was always null, is gone. Expect new reports where your code relied on the old ones, most often for a
missing null check.

### Your own HTTP client

`HttpClientInterface`, and `CurlClient` with it, has one method. It gets a finished request and brings back the answer.

```text
// 5.0.0
public function request(string $method, string $url, array $headers = [], ?array $params = null, int $timeout = 30): ApiResponse;
public function requestRaw(string $method, string $url, array $headers = [], ?array $params = null, int $timeout = 30): string;

// 6.0.0
public function send(HttpRequest $request): ApiResponse;
```

| 5.0.0 | 6.0.0 |
|---|---|
| You wrote `$params` into the query or the body | `$request->url` holds the query, `$request->headers` the content type, `$request->body` the text to send |
| You wrote the parts of an upload from `$params` | `$request->multipart` holds the fields, each under its full name, with a `\CURLFile` or `\CURLStringFile` for a file. `body` is then null, and `headers` state no content type |
| `requestRaw()` answered the text of a download | A download goes through `send()` like every call |
| `requestRaw()` threw for a failure status | Answer every status with `ApiResponse::fromRaw()`, a redirect included, and follow none. Throw `ApiConnectionException` when there is no answer, or only a part of one, and nothing else |
| `include` of a write was in `$params` | It is in the query of `$request->url`, where the API reads it. A test double that looked for it in the body finds nothing |
| `$timeout` | `$request->timeout`: seconds for the whole call, 0 for no limit. `CurlClient` still stops after 10 seconds without a connection |
| You made the answer with `new ApiResponse()` | Make it with `ApiResponse::fromRaw($status, $headers, $body)`, which reads the JSON |
| A test double read `$params` | `json_decode($request->body ?? 'null', true)` for a write, `$request->multipart` for an upload. For a read or a delete, `parse_str((string) parse_url($request->url, PHP_URL_QUERY), $params)`: a number or a boolean is text there |

A client that adds something of its own can hold a `CurlClient` and hand the request on. To change the request use
`$request->withHeader($name, $value)`. Never build a new one from its parts, or what a later release adds is lost.

```php
use Enlivy\ApiResponse;
use Enlivy\HttpClient\CurlClient;
use Enlivy\HttpClient\HttpClientInterface;
use Enlivy\HttpClient\HttpRequest;

final class TimedClient implements HttpClientInterface
{
    public float $seconds = 0.0;

    public function __construct(private readonly HttpClientInterface $client = new CurlClient()) {}

    public function send(#[\SensitiveParameter] HttpRequest $request): ApiResponse
    {
        $start = microtime(true);

        try {
            return $this->client->send($request);
        } finally {
            $this->seconds += microtime(true) - $start;
        }
    }
}
```

### Removed and internal

`projectProspectStages->storeBody()` is gone: it was a copy of `create()`, so call that.
`EnlivyObject::serializeUnsavedValues()` is gone: it served a `save()` the SDK never had. `Enlivy\Util\Set` is internal
and has no methods; it stays so that a record serialized by 5.0.0 is still read. While servers on 5.0.0 and 6.0.0 run
side by side, give each its own cache: 5.0.0 cannot change a record that 6.0.0 wrote, or read past the first page of
its list.

[What You Can Build On](README.md#what-you-can-build-on) names what a release keeps; the rest is marked `@internal`,
such as the requestor behind `getRequestor()`, whose `requestRaw()` answers a `DownloadedFile` too. For an operation or
a parameter the SDK does not cover, call `rawRequest()` on the client.

### Credentials

Credentials given to a client are no longer mixed with the global ones. They fall back to the globals in two
groups. A person's credentials are `api_key`, `access_token` and `refresh_token`: when a client's config names any
of them, all three come from the config. The application's credentials are `client_id` and `client_secret`: when
the config names either, both come from the config. A group the config does not name comes from the globals.
`on_token_refresh` is the client's own when given, otherwise the global one. Setting your OAuth client once with
`Enlivy::configure()` and passing each user's `access_token` and `refresh_token` to `new EnlivyClient()` works as
before.

What changes: an `access_token` given to a client is used even when a global API key is set. A client given an
`access_token` without a `refresh_token` no longer refreshes with the global refresh token; it raises
`AuthenticationException` when its token expires. A client given only a `refresh_token`, or only one of
`client_id` and `client_secret`, is no longer completed from the globals: give both parts of what you set.

A credential given as `null` counts as given. `new EnlivyClient(['access_token' => $user->token])` with no token
used to call as the global person; it now throws `InvalidArgumentException`. Leave the key out to use the global one.
`client_id` and `client_secret` named as `null` no longer take the global pair either: the client is made, but it cannot
refresh, so it fails with `AuthenticationException` when its token expires.

The global `on_token_refresh` also hears of a client that brings its own tokens and no callback, as in 5.0.0: give
such a client its own. A callback must not throw, since the new tokens would then be only in the client.

`Enlivy::toArray()` shows `(set)` in place of a credential. Read a credential from where you keep it.

### Empty filters

A list called with an empty array or an empty collection as `ids` is refused with `InvalidArgumentException` before any
request: 5.0.0 dropped it and listed every record.

An empty text, such as `implode(',', $selected)` with nothing selected, is sent as you give it, as before. Most lists
answer no record for it. Some read no `ids`, or take an empty one as no filter, and answer every record. The lists of
bank transactions, billing schedules and organizations refuse any text with a `422`, so `implode()` never worked there.
Pass `ids` as an array, and skip the call when nothing is selected.

Every other empty filter on a list still means no filter, and `'ids' => null` still means no filter. On a delete, an
empty array, an empty or blank text or a `null` for any parameter is refused with `InvalidArgumentException`, because
the delete could do more than you asked. Leave the parameter out instead. A text is blank when it holds only spaces,
line breaks and characters that do not show, such as a no-break space.

### Values a query cannot carry

A collection is now sent in a query as its values, and an object that writes itself as text as that text, also when it
has public properties, which 5.0.0 sent in its place. Any other object with public properties is sent as them, as
before. An enum is sent as its value on every PHP version; on PHP 8.3 it was sent as a name and a value the API does
not read. `include` takes all of these too, on a read and on a write.

These are refused with `InvalidArgumentException`:

- a date object: write `$date->format('Y-m-d')`
- an object with no public property, such as a record of the SDK: pass its id
- an enum that has no values, a closure or a resource
- an `SplFileInfo`
- a generator that was read before, by you or by an earlier call: pass an array
- a value that holds itself, or goes more than 32 levels deep

Most of them were left out without a word, so the list came back unfiltered. A null or an array inside the list given as
`include` is refused too, where 5.0.0 threw a `TypeError`.

### Emptying the trash

`$client->trashedItems->purge()` takes `entities` (and `organization_id`) and refuses any other key with
`InvalidArgumentException`. A misspelled key, or a plain list such as `purge(['files'])`, used to empty the whole
trash. Write `purge(['entities' => ['files']])`. `purge()` without parameters still empties everything it can reach.

### Webhooks

- `WebhookEvent::fromPayload()` needs `id` and `event`, the names a delivery carries. Test bodies written with
  `type` and `created_at` are refused: write `event` and `occurred_at`.
- It throws `Enlivy\Exception\InvalidArgumentException` for a body it cannot read, where it threw
  `JsonException` or `TypeError`. Catch that one.
- Your code can move to `WebhookEvent::fromRequest()`, which verifies and reads in
  [one step](docs/organization/event-destinations.md#receiving-a-webhook). `WebhookSignature::verify()` still works.
- `$event->eventId` and `$event->createdAt` are null when the delivery does not state them. To act once write
  `$event->eventId ?? $event->id`.
- A secret that is empty or blank is refused, and so is a `whsec_` secret that is not whole: after the prefix comes
  base64 of at least 24 bytes. A test that signs with an invented one, such as `whsec_test`, needs a real shape:
  `'whsec_' . base64_encode(random_bytes(32))`.

### Other calls that answer differently

| Case | Now | What to write |
|---|---|---|
| An id or another value of the address that is empty, `.` or `..`; that holds `/`, `\`, `?`, `#` or a control character, plain or encoded (`%2F`); a plain space; a `%` that is not followed by two hexadecimal digits; or a value encoded twice (`%252F`) | `InvalidArgumentException`, before any request. Every other character is sent, encoded where needed | Check the value before the call. A `%` with two hexadecimal digits is read as already encoded and sent as it is, so write a space as `%20` and a percent sign as `%25`; the rest you need not encode |
| An idempotency key that is empty or blank, as `idempotencyKey` or as an `Idempotency-Key` in `headers` | `InvalidArgumentException`: a write went out with no usable key | Leave it out, or give one |
| A redirect, a success that is not JSON, a list or record that is not one, a download with no contents | `ApiException` with the answer's status, where you got an empty object or an empty text | Catch `ApiException`; check `api_base` |
| `Retry-After` | Up to 30 seconds it is waited for in full, where 5.0.0 waited 5 at most: with two retries a call may hold your code for 60 seconds. Above 30, or when it cannot be read, the call is not retried: `RateLimitException` or `ServerException` at once | Set `max_retry_after`: lower, such as `5` in a web request, or higher. Or wait `retryAfter()` seconds yourself |
| A write with an `Idempotency-Key` given through `headers` | Retried, as with `idempotencyKey` | |
| An `Authorization` header given for one request | Sent as given; a `401` no longer refreshes the client's own token | |
| The token endpoint answers `429` or `5xx` when a client renews its token | `RateLimitException` or `ServerException` with that status, where 5.0.0 threw `AuthenticationException`. A `GET` is retried | Do not sign the person out: the refresh token is still good |
| `users->sendSummaryEmail()`, `authentication->logout()`, `misc->translate()`, `invoiceNetworkExchanges->pull()` | Never retried, since each acts | Call again yourself when a failure reaches you |
| A `null` beside a file | Sent, and read by the API as `null`, so it clears the field; it was left out | Leave the key out to keep what is stored |
| A client or list read back from a cache or a queue | Carries no credentials. A list keeps its rows, and throws when it needs another page | Build the client again and list from it |
| The include `eu_consumer_rates` on `taxClasses` create, update, delete, `retire()` or `unretire()` | `InvalidArgumentException` | Read it with `retrieve()` |
| `users->sendSummaryEmail()` and `frontend->all()` | Take `$params` before the `RequestOptions` | `sendSummaryEmail($id, [], $options)`, or name the argument: `opts: $options` |
| `reorder()` | Answers a `ReorderedCollection` of records; `[0]` and `toArray()` work as before | `foreach` over it. A class of yours that extends one of these services declares `Enlivy\ReorderedCollection` as the return type of `reorder()` |
| An action, an import, a revision, a board or an overview, such as `invoices->email()`, `products->importRetrieve()` and `prospects->board()` | A plain `EnlivyObject` with the same fields, where the object was of the service's record | Do not check it with `instanceof Invoice`, and do not type it as one: a parameter, a property or a return typed `Invoice` throws a `TypeError` |
| `eventDestinations->test()`, `invoices->peppolPush()`, `invitationCodes->referrals()` and `referralsForCode()` | An `EventDelivery`, an `InvoiceNetworkExchange`, and lists of `User`, as the API answers | A class of yours that overrides one of the first two declares that return type |
| `emailPreviews->retrieve()` | Answers the page: `->html` holds it. It used to answer an empty object | Read `html` |
| `autoPagingIterator()`, when the API answers a page already read, or pages that do not say their number | `ApiException`, where it went on forever | |
| A file inside a collection | The collection is sent as its items and the file as a file, where the body went out as JSON with no file | |
| A generator in a body, or another collection that gives its items once and writes no JSON of its own | Its items are sent, the rows of a `PDOStatement` too, where 5.0.0 sent `{}`, or the text of the statement, and lost them. One that was read before is refused with `InvalidArgumentException` | To send it twice, pass an array: `iterator_to_array($rows, false)` |
| A file an object gives in its `jsonSerialize()` | The body is an upload with that file, where JSON with its local path was sent | |
| An `SplFileInfo` anywhere in a body, such as a framework's uploaded file | `InvalidArgumentException` naming the field, where `{}` or its local path was sent | `new \CURLFile($path, $mimeType, $originalName)` |
| A collection, or an object with `jsonSerialize()`, beside a file | Its items are sent, where 5.0.0 threw an `Error`. One that also writes itself as text is sent as that text, as before, unless it gives its items once. One whose `jsonSerialize()` gives an object that is no list of values is refused with `InvalidArgumentException` | |
| Any other object beside a file: no file, no text, no enum with values, no collection, no `jsonSerialize()` | `InvalidArgumentException` naming the field, where 5.0.0 threw an `Error` | Send its values |
| A body that holds itself | `InvalidArgumentException`, where 5.0.0 threw a `JsonException` | |
| A header whose name or value holds a line break or a null byte, or whose name is no header name | `InvalidArgumentException`, before any request | Clean the value first |
| `api_base` that is no `http` or `https` address, or has a query or a fragment | `InvalidArgumentException` when it is set | Give the address alone |

## Coming from an older version

Upgrade one version at a time. Each guide is kept at the release it was written for.

| To reach | Read |
|---|---|
| 5.0.0 | [the guide at 5.0.0](https://github.com/enlivy/enlivy-php/blob/5.0.0/UPGRADING.md) |
| 4.2.0 | [the guide at 4.2.0](https://github.com/enlivy/enlivy-php/blob/4.2.0/UPGRADING.md) |
| 4.1.0 | [the guide at 4.2.0](https://github.com/enlivy/enlivy-php/blob/4.2.0/UPGRADING.md) |
| 4.0.0 | [the guide at 4.2.0](https://github.com/enlivy/enlivy-php/blob/4.2.0/UPGRADING.md) |
| 3.5.0 | [the guide at 3.5.0](https://github.com/enlivy/enlivy-php/blob/3.5.0/UPGRADING.md) |
| 3.4.0 | [the guide at 3.5.0](https://github.com/enlivy/enlivy-php/blob/3.5.0/UPGRADING.md) |
| 3.3.0 | [the guide at 3.5.0](https://github.com/enlivy/enlivy-php/blob/3.5.0/UPGRADING.md) |
| 3.2.0 and earlier | [the guide at 3.2.0](https://github.com/enlivy/enlivy-php/blob/3.2.0/UPGRADING.md) |
