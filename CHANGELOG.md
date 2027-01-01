# Changelog

All notable changes to `enlivy/enlivy-php` are documented here. This project
adheres to [Semantic Versioning](https://semver.org/).

## [6.0.1] - 2027-01-01

Nothing changes for your code.

### Fixed

- The SDK's own checks pass with the newest PHPStan: `trashedItems->purge()` and `engagementOptOuts->delete()` refuse an unknown key as before, written another way

## [6.0.0] - 2027-01-01

The API has dated versions, and the SDK states the one it was written for. A webhook is verified and read in one
step, a download answers the file with its name, and an HTTP client of your own has one method. Several calls that
went wrong quietly are now refused. New on the pages: [API Version](README.md#api-version),
[Retries](docs/errors.md#retries), [What You Can Build On](README.md#what-you-can-build-on),
[Receiving a webhook](docs/organization/event-destinations.md#receiving-a-webhook),
[Global and Per-Client Credentials](docs/authentication.md#global-and-per-client-credentials).
What to check on your side is in [UPGRADING](UPGRADING.md).

### Added

- `Enlivy::API_VERSION`, sent as `Enlivy-Version` with every request, a token refresh included; `Enlivy::setApiVersion()` and the setting `api_version`; `discovery->versions()`
- `max_retry_after`, with `Enlivy::setMaxRetryAfter()`: the longest `Retry-After` the SDK waits for, 30 seconds by default
- `WebhookEvent::fromRequest()` and `WebhookSignature::verifyHeaders()`: the Standard Webhooks headers, a time tolerance, and two secrets while one is rotated
- `WebhookEvent::$eventId`, `$apiVersion`, `$installationId` and `$payload`, the delivery whole; `$eventId` and `$createdAt` are null when it does not state them; `EventDestination::$api_version`
- `analytics->unpaidInvoiceTotals()`; filters `type` on `invoices` and `direction` on `invoiceNetworkExchanges`
- `Enlivy\ReorderedCollection`, the list a `reorder()` answers
- `Enlivy\DownloadedFile`, the file a download answers: `contents`, `name`, `contentType` and `requestReference`; used as text it is the contents
- `rawRequest()` on both clients, for an operation or a parameter the SDK does not cover yet; `EnlivyClientInterface` has it too, so a class of yours that implements it needs it
- `ApiException::$requestReference` and `getRequestReference()`, what to quote to support
- Every method states the fields it takes, which ones are required and the values they allow, for your editor, PHPStan and Psalm, which may now report [an array built elsewhere](UPGRADING.md#the-fields-of-a-call)
- An update says what becomes of the rows a record already has, and the `id` and `_deleted` that change or remove one; a list says which filters are refused alone
- Every record states the fields and the includes the API answers, `Invoice::$receiver_user` among them
- `$params` on `users->sendSummaryEmail()`, with `date_from` and `date_to`, and on `frontend->all()`, with `locale`
- Guides corrected, a page for AI assistants added, and every PHP example checked against what the API takes
- A service or a method that does not exist names the one you may mean: `customers` says `organizationUsers`, `all()` says `list()`; a method still throws PHP's `Error`
- A record and a map can be looped over and counted: `EnlivyObject` is `IteratorAggregate` and `Countable`

### Changed

- `HttpClientInterface` has one method, `send(HttpRequest $request): ApiResponse`, in place of `request()` and `requestRaw()`; the new `HttpRequest` is a finished request, changed with `withHeader()`
- Every download but a data export answers a `DownloadedFile` where it answered a string
- `delete()` and `restore()` answer an `EnlivyObject` with the API's `status` where they stated the record, which never came; the few that answer the record keep it
- A setting a client or `Enlivy::configure()` does not know is refused
- Beside a file an empty array is refused and a `null` is sent, where both were left out; an object that holds nothing to send is refused, where an `Error` was thrown
- A filter the API does not take is refused on every list, board, event trail and import list, those of `EnlivyPortalClient` included, where 5.0.0 sent it from many of them; the global filters, such as `q`, `ids` and `page`, are sent from every list
- An `include` the API does not take is refused on every method that takes one, where 5.0.0 sent it from some of them
- `users->sendSummaryEmail()` and `frontend->all()` take their `RequestOptions` after `$params`
- 25 methods [need their `$params`](UPGRADING.md#the-fields-of-a-call), where the API always requires a field
- What is not to be built on is marked `@internal` and may change in any release; `EnlivyObject::serializeUnsavedValues()`, which served nothing, is removed
- Credentials fall back to the global ones in two groups, the person's and the application's, and are no longer mixed; one given as `null` counts as given
- Refused: an empty array as `ids` on a list, a blank or `null` parameter on a delete, a blank idempotency key, a value a query cannot carry, an `SplFileInfo`, a generator that was read before
- `trashedItems->purge()` takes `entities` and `organization_id` alone, `engagementOptOuts->delete()` `organization_engagement_list_id` and `organization_id`
- An id that is empty or would change the address of the request is refused, and so is an `api_base` that is no `http` or `https` address, or has a query or a fragment
- `ApiException` for a redirect, on a download too, an empty download, a success that is not JSON, and an answer that is not the record or list asked for
- A `Retry-After` up to `max_retry_after` is waited for in full, where 5 seconds was the most, so a call may take 60 seconds more; a longer or unreadable one is not retried
- A `GET` that acts is never retried: `users->sendSummaryEmail()`, `authentication->logout()`, `misc->translate()`, `invoiceNetworkExchanges->pull()`
- A token refresh answered with `429` or `5xx` throws `RateLimitException` or `ServerException`, where it was an `AuthenticationException`
- Given through `headers` for one request, an `Authorization` no longer refreshes the client's token on a `401`, and a write's `Idempotency-Key` makes it retried
- `WebhookEvent::fromPayload()` needs `id` and `event`, and throws `InvalidArgumentException` for a body it cannot read
- `Enlivy::toArray()` shows a credential as `(set)`; a serialized client or list carries none
- `on_token_refresh` takes any callable; the include `eu_consumer_rates` is for `taxClasses->retrieve()` alone
- The installed package leaves out the tests and the contributor files, and no longer suggests `guzzlehttp/guzzle`

### Fixed

- `WebhookEvent::$type` and `$createdAt` were always empty; `emailPreviews->retrieve()` answered an empty object, and answers the page as `html`
- A collection in a query was left out without a word, and an enum was sent wrong on PHP 8.3; both are sent as their values
- `autoPagingIterator()` went on forever when the API answered a page already read
- Downloads were not retried and did not refresh an expired token
- An upload with nested data or files, or with files in a collection, was not sent as it was given; a generator in a body was sent as `{}`
- A header given for one request was sent beside the default of the same name in another letter case
- Types stated for amounts, numbers and texts on checkout sessions, prefixes, payslips, tax events, filing periods, working time, deliveries and API credentials
- A map is stated as the object it is, a field that may be null says so, and a list states its records
- Actions, imports, revisions and boards came as the service's record: they answer an `EnlivyObject`, or the [record that it is](UPGRADING.md#other-calls-that-answer-differently)

### Removed

- `projectProspectStages->storeBody()`, a copy of `create()`; the filter `status` on `organizationUsers->list()`, which the API never read; `$object` in the records' PHPDoc, which was always null

### Security

- A webhook checked with an empty, blank or incomplete secret is refused; an empty one used to verify a body signed with an empty key
- A header name or value with a line break is refused
- A client's own credentials no longer show in a dump, a serialized object or a stack trace

## [5.0.0] - 2026-12-26

The books, assets, cash registers, marketing email and tax returns join the SDK. A person's identity is kept
as documents, and a contact says what it is. Branding lives on the organization and its projects. New guides: [Accounting](docs/organization/accounting.md),
[Assets](docs/organization/assets.md), [Cash Registers](docs/organization/cash-registers.md),
[Engagement](docs/organization/engagement.md), [Message Deliveries](docs/organization/message-deliveries.md),
[Return Files](docs/organization/taxes.md#return-files), [Identity Documents](docs/organization/users.md#identity-documents),
[Moving a Schedule to Enlivy](docs/organization/billing-schedules.md#moving-a-schedule-to-enlivy).
What to change on your side is in [the guide at 5.0.0](https://github.com/enlivy/enlivy-php/blob/5.0.0/UPGRADING.md).

### Added

- Books: `accountants`, `accountingAccounts`, `accountingAssets`, `accountingAssetCosts`, `accountingBooks`, `accountingBookFiles`, `accountingEntries`, `accountingFiscalYears`, `accountingJournals`, `accountingOpeningImports`, `accountingPeriods`, `accountingPostingRules`, `accountingProfitTaxAdjustments`, `accountingProfitTaxCarryforwards`, `accountingSpreads`
- Assets and cash registers: `assets`, `assetTypes`, `assetPlaces`, `assetMovements`, `assetCounts`, `cashRegisters`, `cashRegisterZReports`
- Marketing email and deliveries: `engagementEmails`, `engagementLists`, `engagementSequences`, `engagementOptOuts`, `messageDeliveries`, `messageSuppressions`; portal `engagement`; include `message_deliveries` on the notification logs
- Tax returns: `taxReturnFiles`, `taxReturnCorrections`, `taxFilings->coverage()` and `reconciliations()`; on `taxFilingPeriods` `returnFileInputs()`, `previewReturnFile()`, `confirmReturnFile()`, `writeReturnFile()`, `salesJournal()`, `purchaseJournal()`, `reconciliations()`; `taxEvents->extract()`; `misc->determineTaxTreatment()`; `invoices->updateTaxTreatment()`; `frontend->taxCoverage()`
- `userIdentityDocuments`; `organizationUsers` include `identity_documents`; portal `profile->identityDocuments()` and `createIdentityDocument()`; `identity_documents` on contract and template parties; `national_identifier` on an invoice's inline person
- `User::$kind` and `$parent_organization_user_id`, with their include and filters; `organizationUsers->emailNotifications()` and `updateEmailNotifications()`
- `billingSchedules->migrate()`, `previewMigrate()`, `pause()`, `resume()`, `cancel()`
- `invoiceNetworkExchanges->respond()` and `resolve()`; filters `kind`, `response`, `resolution`
- `tasks->link()`, `unlink()`, `snooze()`, `unsnooze()`, `addTag()`, `removeTag()`; `reports->bulk()`; `misc->createUploadLink()`, `determineBank()`, `testSms()`; portal `reports->summary()`
- `Project::$branding_name`, `$branding_logo_organization_file_id`, `$branding_icon_organization_file_id`; `projects` includes `branding_logo_file`, `branding_icon_file`
- `InvoicePrefix::$organization_project_id`; `invoicePrefixes` include `organization_project`
- `invoices` include `network_exchange`: where the invoice stands with its e-invoicing network
- `discovery->program()`, `topic()` and `topicSection()`
- `eventTrails()` on `bankTransactions`, `taxFilingPeriods` and `taxFilingPeriodPayments`
- Invoice includes `settlement`, `books`, `tax_treatment`, `tax_threshold`, `organization_currency_value`, `billing_schedule`, `proposal`; `books` on receipts, payslips and bank transactions; those of one record are for `retrieve()`, not `list()`; more in [Includes](docs/includes.md) and [Filters](docs/filters.md)
- 124 enums, and new cases on others: [Enums](docs/enums.md)

### Changed

- `exportData` is `dataExports`, with its resource and enums; `download()` answers an object with `url` and `expires_at`, a link good for one hour
- `Employment\Types::DAY_LABOURER` is `DAY_LABORER`, `WorkingTime\AbsenceReasons::CARERS_LEAVE` is `CAREGIVER_LEAVE`; the API refuses the old values
- `User::$is_business_entity` follows the contact's `kind`, no longer its role
- Writes on `taxFilingPeriods` and `taxFilingPeriodPayments` need the Accounting pack

### Fixed

- `taxFilingJurisdictions`, `taxFilingPeriods` and `taxFilingPeriodPayments` answered `404`: they call `tax-filings/…`, where the API moved them
- `discovery->resource()` and `portalResource()` failed with a `TypeError` on a resource with an `id` field
- `include` on a create, update or action was ignored: it travels on the query string, where the API reads it
- Includes, filters and returned fields the API already served and the SDK refused or did not name

### Removed

- The three branding fields of `HelpdeskInbox` and `HelpdeskSettings`, with their includes `branding_logo_file` and `branding_icon_file`: brand the inbox's project
- `InvoicePrefix::$custom_logo_file_id` and its include `custom_logo`: set `organization_project_id`
- The include `last_peppol_exchange` on `invoices`, portal `invoices` and `tenantBillingInvoices`
- `User::$information` and `information` for a person anywhere it was sent (`422`); `person_information` and `user_information` in the `frontend` answers
- `tenantBillingInvoices` includes `bank_account`, `invoice_prefix`, `sender_user`, `deleted_by_user`, `tag_ids`, `contract`, `organization_tasks`; `TenantBilling\MeteredDomains::RECEIPT`

## Earlier releases

The full notes of each are in the
[changelog at 4.2.0](https://github.com/enlivy/enlivy-php/blob/4.2.0/CHANGELOG.md).

| Version | Date | What it brought |
|---|---|---|
| 4.2.0 | 2026-10-28 | Apps, for a developer's own tools; refusals carry a code and facts; `Analytics\StandardStatuses` is deprecated |
| 4.1.0 | 2026-10-16 | Include and filter names match what each endpoint accepts |
| 4.0.1 | 2026-10-16 | Three services answer their own record class |
| 4.0.0 | 2026-10-16 | **Breaking.** Portal access in one model: access grants, project roles and bundle attachments |
| 3.5.0 | 2026-10-15 | Helpdesk teams and reply deadlines; sign-in and account management leave the SDK |
| 3.4.0 | 2026-10-01 | Checkout sessions, and invoice payment from an emailed link |
| 3.3.0 | 2026-09-27 | Tasks rebuilt on typed stages, with links, comments and reminders |
| 3.2.0 | 2026-09-15 | Helpdesk, a bank statement archive and a unified connections feed |
| 3.1.0 | 2026-09-03 | Prospect statuses become stages; payroll, pipelines and duplicate merging |
| 3.0.0 | 2026-08-30 | **Breaking.** `unit_code` replaces `unit_lang_map`; bank transaction states change |
| 2.8.1 | 2026-08-25 | A person's address is optional again |
| 2.8.0 | 2026-08-24 | Proposals that quote in one currency and settle in another |
| 2.7.0 | 2026-08-19 | Expiring public files, tiered package prices and the trash |
| 2.6.0 | 2026-08-10 | Blocked identifiers |
| 2.5.0 | 2026-08-08 | CSV imports and sandbox organizations |
| 2.4.0 | 2026-07-29 | Payment reminders, narrower OAuth consent and tax registrations beyond VAT |
| 2.3.1 | 2026-07-23 | Billing schedules created from a package |
| 2.3.0 | 2026-07-20 | The code of 2.2.0 under another tag |
| 2.2.0 | 2026-07-20 | E-invoicing status and document type |
| 2.1.0 | 2026-07-20 | Payment method binding and integration keys |
| 2.0.0 | 2026-07-19 | **Breaking.** Tax compliance, invoice refunds and schedules from proposals |
| 1.1.0 | 2026-06-29 | Subscription cycle lengths and customer self-service |
| 1.0.0 | 2026-06-12 | **Breaking.** First stable release; webhooks become event destinations |
| 0.2.0 | 2026-05-18 | Tenant billing and invoice charging |
| 0.1.0 and earlier | | See the Git tags |
