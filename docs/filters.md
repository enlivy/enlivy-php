# Using Filters on List Endpoints

All `list()` endpoints support filtering via query parameters. The SDK validates filter names client-side before sending the request, catching typos and unsupported parameters early.

## Basic Usage

```php
// Filter invoices by status and direction
$invoices = $client->invoices->list([
    'status' => 'draft',
    'direction' => 'outbound',
    'limit' => 25,
]);

// Date range filtering
$invoices = $client->invoices->list([
    'created_at_from' => '2024-01-01T00:00:00Z',
    'created_at_to' => '2024-12-31T23:59:59Z',
]);

// Combine with includes
$prospects = $client->prospects->list([
    'source_type' => 'inbound',
    'include' => ['organization_prospect_stage', 'assigned_organization_user'],
    'limit' => 10,
]);
```

## Global Filters

The SDK takes these filters on every `list()`. The API reads `limit` and `page` on every list that answers in
pages. The others are read by the lists whose pages name them, and a list that does not read one may ignore it:

| Filter | Type | Description |
|--------|------|-------------|
| `q` | string (min: 3) | Search |
| `q_in` | array | The fields `q` searches, such as `['title']`. One the record is not searched by is refused with a `422` |
| `ids` | array, or string (comma-separated); on `bankTransactions`, `billingSchedules` and `organizations` an array alone | Filter by specific IDs (max 30). Rejected when `q` is used. Pass an array, and skip the call when nothing is selected. An empty array or collection is refused by the SDK, since SDK 5.0.0 dropped it and listed every record. An empty text is sent as you give it: most lists answer no record, some read no `ids` or take an empty one as no filter and answer every record, and the three that take an array alone refuse any text with a `422`. Leave `ids` out, or pass `null`, for no filter |
| `order_by` | string | Sort by attribute (default: `created_at`) |
| `order` | string (`asc`\|`desc`) | Sort direction (default: `desc`) |
| `page` | integer | Pagination page number |
| `limit` | integer (max: 50) | Page size (default: 30, maximum: 50). The API reads no `per_page` |
| `deleted` | integer (`-1`\|`0`\|`1`) | `-1` = include deleted, `0` = active only, `1` = deleted only |
| `tag_ids` | string (comma-separated) | Filter by tag IDs |

Global filters are **not** listed in each service's `AVAILABLE_FILTERS` constant: they are always accepted automatically.

`include_meta` is passed through on every list too. It is not a filter: it asks for count blocks in
the response `meta`, read with `getMeta()`. Most lists answer `navigation`; some add their own:
`navigation_by_state`, `navigation_by_assignment`, `navigation_by_waiting_on`, `navigation_by_teammate`
and `navigation_by_team` on `helpdeskConversations`, `navigation_by_category` on `helpdeskInboundEmails`.

```php
$queue = $client->helpdeskConversations->list(['include_meta' => 'navigation_by_state']);
$counts = $queue->getMeta()['navigation_by_state'];
```

```php
// Search and pagination
$results = $client->invoices->list([
    'q' => 'Acme Corp',
    'limit' => 10,
    'page' => 2,
    'order_by' => 'issued_at',
    'order' => 'desc',
]);

// Filter by IDs
$specific = $client->invoices->list([
    'ids' => 'org_inv_abc,org_inv_def,org_inv_ghi',
]);

// Include soft-deleted records
$withDeleted = $client->invoices->list([
    'deleted' => -1,
]);
```

## Validation

The SDK validates filter names before sending the request. Unknown filters throw an `InvalidArgumentException`:

```php
use Enlivy\Exception\InvalidArgumentException;

try {
    $client->invoices->list([
        'nonexistent_filter' => 'value',
    ]);
} catch (InvalidArgumentException $e) {
    // "Unknown filter(s): nonexistent_filter. Available filters for this resource: direction, status, ... (plus global filters: q, q_in, ids, ...)"
    echo $e->getMessage();
}
```

> **Note:** The SDK validates filter **names** only, not filter **values**. Value validation (e.g., checking that `status` is a valid enum) is done by the API and returns a 422 error.

## Referencing Available Filters

Each service exposes its valid filters as constants:

```php
// Resource-specific filters
$filters = $client->invoices::AVAILABLE_FILTERS;
// ['direction', 'status', 'is_downloadable', 'is_tax_charged', 'paid_at_from', ...]

// Global filters (accepted on every service. The API ignores `per_page`: use `limit`)
$globals = $client->invoices::GLOBAL_FILTERS;
// ['q', 'q_in', 'ids', 'order_by', 'order', 'page', 'per_page', 'limit', 'deleted', 'tag_ids']
```

## Date Range Filters

A date range takes both ends, `_from` and `_to`. **Send both, always**: one alone is a `422` on most lists. For a range
open at one end, send a date far enough away:

```php
<?php

$june = $client->invoices->list([
    'issued_at_from' => '2026-06-01T00:00:00Z',
    'issued_at_to' => '2026-06-30T23:59:59Z',
]);

// Due before now, however long ago
$late = $client->invoices->list([
    'status_group' => 'unpaid',
    'due_at_from' => '2020-01-01T00:00:00Z',
    'due_at_to' => gmdate('Y-m-d\TH:i:s\Z'),
]);
```

- `_from` is before `_to`, or equal to it.
- A filter on a moment (`_at_`) takes `2026-06-30T23:59:59Z`, and one on a day (`_date_`, `_on_`, `period_`) takes
  `2026-06-30`.
- A moment is read in UTC (`Z`) or with the offset you state: `2026-06-01T00:00:00+03:00` is midnight in Bucharest.
- These take one end alone: `tasks`, `proposals` (`sent_at`, `accepted_at`), the notification logs, event trails, tax
  events, tax filing periods and their payments, accounting entries, asset movements and counts.

## Available Filters by Service

### Invoicing

**`invoices`**

| Filter | Type |
|--------|------|
| `direction` | `inbound`, `outbound` |
| `type` | `standard`, `advance`, `proforma`, `reversal`; one value or several, as an array or comma separated |
| `status` | `approval_required`, `draft`, `scheduled`, `pending`, `sent_email`, `sent_physical`, `payment_partial`, `paid`, `solved`, `overdue`, `cancelled`; one value or several, as an array or comma separated |
| `is_downloadable` | bool |
| `is_tax_charged` | bool |
| `source` | `internal`, `external` |
| `currency` | string (3-char ISO code) |
| `total` | numeric (exact match) |
| `bank_account_id` | string |
| `organization_sender_user_id` | string |
| `organization_receiver_user_id` | string |
| `organization_user_id` | string (sender or receiver) |
| `product_ids` | string[] (any line item on one of these products) |
| `network_exchange` | `not_available`, `available`, `available_scheduled`, `not_exchanged`, `not_exchanged_and_not_scheduled`, `exchanged` |
| `peppol_exchange_push_option` | string |
| `peppol_exchange_pushed` | string |
| `is_api_charge` | bool |
| `api_charged_organization_id` | string |
| `paid_at_from`, `paid_at_to` | datetime |
| `issued_at_from`, `issued_at_to` | datetime |
| `due_at_from`, `due_at_to` | datetime |
| `created_at_from`, `created_at_to` | datetime |
| `updated_at_from`, `updated_at_to` | datetime |
| `status_group` | `issued`, `unpaid`, `settled`; one value or several, [each holding these statuses](organization/invoices.md#statuses) |
| `issued_within_last_days` | integer |
| `paid_within_last_days` | integer |
| `tax_total_source` | `determined`, `stated` |
| `total_from`, `total_to` | numeric |

**`receipts`**

| Filter | Type |
|--------|------|
| `direction` | `inbound`, `outbound` |
| `status` | Same as invoices |
| `organization_invoice_id` | string[] |
| `paid_at_from`, `paid_at_to` | datetime |
| `issued_at_from`, `issued_at_to` | datetime |
| `due_at_from`, `due_at_to` | datetime |
| `created_at_from`, `created_at_to` | datetime |
| `updated_at_from`, `updated_at_to` | datetime |
| `bank_account_id` | string |
| `currency` | string |
| `has_receiver_user` | bool |
| `has_sender_user` | bool |
| `organization_receiver_user_id` | string |
| `organization_sender_user_id` | string |
| `organization_user_id` | string |
| `total` | numeric |

**`invoicePrefixes`**

| Filter | Type |
|--------|------|
| `type` | `standard`, `reversal`, `proforma`, `advance` |

**`invoiceNotificationLogs`**

| Filter | Type |
|--------|------|
| `organization_invoice_id` | string |
| `types` | `network_exchange_auto_push`, `email`, `email_auto_send`, `email_reminder_upcoming`, `email_reminder_overdue`, `sms_reminder_upcoming`, `sms_reminder_overdue` (comma-separated or array) |
| `created_at_from`, `created_at_to` | datetime |

**`invoiceScheduledReminders`**

| Filter | Type |
|--------|------|
| `from`, `to` | datetime |
| `type` | `email_reminder_upcoming`, `email_reminder_overdue` |
| `organization_invoice_id` | string |

**`invoiceNetworkExchanges`**

| Filter | Type |
|--------|------|
| `direction` | `inbound`, `outbound` |
| `organization_invoice_id` | string |
| `invoice_state` | `any`, `attached`, `unattached` |
| `created_at_from`, `created_at_to` | datetime |
| `updated_at_from`, `updated_at_to` | datetime |
| `organization_user_id` | string |
| `status` | `pending`, `change_required`, `processing`, `rejected`, `rejected_at_exchange`, `failed`, `failed_credentials_expired`, `success`, `success_pending_archive`, `success_in_exchange_queue` |
| `kind` | `document`, `response` |
| `response` | `objected` |
| `resolution` | `open`, `corrected`, `resolved` |

### CRM

**`prospects`**

| Filter | Type |
|--------|------|
| `organization_prospect_stage_id` | string |
| `organization_prospect_pipeline_id` | string |
| `assigned_organization_user_id` | string |
| `assigned_organization_project_id` | string |
| `source_type` | `inbound`, `outbound` |
| `source_channel` | string |
| `source_medium` | string |
| `source_campaign` | string |
| `is_stalled` | bool (rejected alongside a search query) |
| `email` | string |
| `state_qualified_at_from`, `state_qualified_at_to` | datetime |
| `state_disqualified_at_from`, `state_disqualified_at_to` | datetime |
| `state_won_at_from`, `state_won_at_to` | datetime |
| `state_lost_at_from`, `state_lost_at_to` | datetime |
| `created_at_from`, `created_at_to` | datetime |
| `updated_at_from`, `updated_at_to` | datetime |

**`prospectActivities`**

| Filter | Type |
|--------|------|
| `organization_prospect_id` | string |
| `organization_report_id` | string |
| `organization_file_id` | string |
| `organization_prospect_stage_path_id` | string |
| `performed_by_organization_user_id` | string |
| `activity_at_from`, `activity_at_to` | datetime |
| `created_at_from`, `created_at_to` | datetime |

### Contracts

**`contracts`**

| Filter | Type |
|--------|------|
| `organization_contract_status_id` | string |
| `organization_receiver_user_id` | string |
| `organization_sender_user_id` | string |
| `organization_user_id` | string |
| `parent_organization_contract_id` | string |
| `awaiting_signature` | bool (not yet signed by every party, and not settled) |
| `awaiting_my_signature` | bool (with `organization_user_id`: that party still owes a required signature) |
| `awaiting_others_signature` | bool (with `organization_user_id`: awaiting signatures, none of them that party's) |
| `category` | `core`, `amendment`, `addenda`, `supplement` |
| `locale` | `en`, `ro`, `de`, `fr`, `nl`, `da` |
| `source` | `uploaded`, `internal` |
| `direction` | `inbound`, `outbound` |
| `issued_at_from`, `issued_at_to` | datetime |
| `ends_at_from`, `ends_at_to` | datetime |
| `created_at_from`, `created_at_to` | datetime |
| `updated_at_from`, `updated_at_to` | datetime |

### Banking

**`bankTransactions`**

| Filter | Type |
|--------|------|
| `state` | `backlog`, `completed`, `unbalanced`, `trashed` |
| `direction` | `inbound`, `outbound` |
| `connection_entity_type` | `invoice`, `receipt`, `bank_transaction`, `user`, `payslip`, `tax_filing_period`, `cash_register_z_report` |
| `connection_entity_id` | string |
| `created_at_from`, `created_at_to` | datetime |
| `updated_at_from`, `updated_at_to` | datetime |
| `bank_account_id` | string: the id every other call names `organization_bank_account_id` |
| `organization_bank_transaction_cost_type_id` | string |

### Billing & Packages

**`billingSchedules`**

| Filter | Type |
|--------|------|
| `status` | `pending`, `active`, `payment_method_required`, `payment_failed`, `paused`, `awaiting_payment`, `completed`, `cancelled` |
| `status_not` | any `status` value, excluded |
| `name` | string |
| `direction` | `inbound`, `outbound` |
| `organization_sender_user_id` | string |
| `organization_receiver_user_id` | string |
| `organization_user_id` | string (sender or receiver) |
| `organization_contract_id` | string |
| `organization_bank_account_id` | string |
| `subscription_only` | bool (only schedules built from a subscription package) |
| `exclude_tenant_billing` | bool (leave out schedules that bill your Enlivy subscription) |
| `starts_at_from`, `starts_at_to` | datetime |
| `ends_at_from`, `ends_at_to` | datetime |
| `created_at_from`, `created_at_to` | datetime |
| `updated_at_from`, `updated_at_to` | datetime |
| `status_group` | `ongoing`, `payment_issue`, `ended`; one value or several, [each holding these statuses](organization/billing-schedules.md#statuses-of-a-schedule) |
| `frequency` | `weekly`, `biweekly`, `monthly`, `every_3_months`, `every_6_months`, `yearly`; an array, also for one value |
| `organization_billing_package_id` | string |
| `organization_billing_package_subscription_term_id` | string |
| `product_ids` | string[] (any line on one of these products) |
| `ends_within_last_days` | integer |
| `cancelled_within_last_days` | integer |

**`billingPackages`**

| Filter | Type |
|--------|------|
| `is_active` | bool |
| `type` | `subscription`, `one_time` |
| `organization_project_id` | string |
| `only_available` | bool |
| `name`, `description` | string |

**`proposals`**

| Filter | Type |
|--------|------|
| `status` | `draft`, `lead_configured`, `sent`, `viewed`, `accepted`, `agreed`, `first_payment_pending`, `active`, `completed`, `rejected`, `expired` |
| `currency` | string (3-char ISO code) |
| `organization_project_id` | string |
| `organization_billing_package_id` | string |
| `organization_prospect_id` | string |
| `organization_receiver_user_id` | string |
| `status_group` | `open`, `won`, `lost`, [each holding these statuses](organization/proposals.md#filter-by-status) |
| `sent_at_from`, `sent_at_to` | datetime |
| `sent_within_last_days` | integer |
| `accepted_at_from`, `accepted_at_to` | datetime |
| `accepted_within_last_days` | integer |

**`proposalNotificationLogs`**

| Filter | Type |
|--------|------|
| `organization_proposal_id` | string |
| `types` | `email`, `email_seller_viewed`, `email_seller_accepted`, `email_seller_rejected`, `email_seller_expired`, `email_seller_contract_generated` (comma-separated or array) |
| `created_at_from`, `created_at_to` | datetime |

**`reportNotificationLogs`**

| Filter | Type |
|--------|------|
| `organization_report_id` | string |
| `types` | `email` (comma-separated or array) |
| `created_at_from`, `created_at_to` | datetime |

### Payroll

**`payslips`**

| Filter | Type |
|--------|------|
| `status` | `pending`, `approval_required`, `rejected`, `approved`, `paid` |
| `organization_sender_user_id` | string |
| `organization_receiver_user_id` | string |
| `organization_user_id` | string (sender or receiver) |
| `paid_at_from`, `paid_at_to` | datetime |
| `issued_at_from`, `issued_at_to` | datetime |
| `created_at_from`, `created_at_to` | datetime |
| `updated_at_from`, `updated_at_to` | datetime |

**`employments`**

| Filter | Type |
|--------|------|
| `organization_user_id` | string |
| `type` | `permanent`, `fixed_term`, `part_time`, `day_laborer`, `copyright`, `contractor`, `internship` |
| `active_on` | date (`Y-m-d`): the employments whose term covers that day |

**`workingTimeTerms`**

| Filter | Type |
|--------|------|
| `organization_employment_id` | string |
| `effective_on` | date (`Y-m-d`): the term in force on that day |

**`workingTimeDays`**

| Filter | Type |
|--------|------|
| `organization_employment_id` | string |
| `date_from`, `date_to` | date (`Y-m-d`) |

### Reports

**`reports`**

| Filter | Type |
|--------|------|
| `organization_report_schema_id` | string |
| `organization_user_id` | string |
| `organization_user_role_id` | string |
| `organization_project_id` | string |
| `reported_by_organization_user_id` | string |
| `report_date_from`, `report_date_to` | date (Y-m-d) |
| `organization_task_id`, `recipient_organization_user_id` | string |
| `kind` | `Enums\ReportSchema\Kinds` |
| `status` | `Enums\Report\Statuses` |
| `awaiting_acknowledgement` | boolean |
| `linked_type`, `linked_id` | together: `invoice`, `contract`, `receipt`, `proposal`, `billing_schedule`, `prospect` or `task`, and its id |

**`reportSchemas`**: `id`, `title`, `description`, and `kind` (`Enums\ReportSchema\Kinds`).

### Content

**`guidelines`**

| Filter | Type |
|--------|------|
| `id` | string |
| `organization_project_id` | string |
| `created_at_from`, `created_at_to` | datetime (with `q`) |
| `updated_at_from`, `updated_at_to` | datetime (with `q`) |

**`playbooks`**

| Filter | Type |
|--------|------|
| `id` | string |
| `parent_organization_playbook_id` | string |
| `organization_project_id` | string |
| `created_at_from`, `created_at_to` | datetime (with `q`) |
| `updated_at_from`, `updated_at_to` | datetime (with `q`) |

**`reusableContent`**

| Filter | Type |
|--------|------|
| `scope` | string |
| `entity_type` | `contract`, `playbook` |
| `created_at_from`, `created_at_to` | datetime |
| `updated_at_from`, `updated_at_to` | datetime |

### Projects

**`projects`**

| Filter | Type |
|--------|------|
| `title`, `description` | string |
| `created_at_from`, `created_at_to` | datetime (with `q`) |
| `updated_at_from`, `updated_at_to` | datetime (with `q`) |

**`tasks`** (`tasks->board()` takes `q` and all of these except `title`, `content`, `organization_task_stage_id`, `parent_organization_task_id`, `is_subtask` and `unplaced`)

| Filter | Type |
|--------|------|
| `title`, `content` | string |
| `status` | array of `Enums\Task\TaskStatuses` |
| `organization_task_stage_id` | string |
| `parent_organization_task_id` | string |
| `is_subtask` | boolean |
| `unplaced` | boolean: open top-level tasks with no stage |
| `organization_project_id` | string |
| `without_project` | boolean |
| `assignee_organization_user_id`, `participant_organization_user_id`, `created_by_organization_user_id` | string |
| `organization_invoice_id`, `organization_prospect_id`, `related_organization_task_id` | string |
| `due_at_from`, `due_at_to`, `completed_at_from` | datetime |
| `organization_file_id` | string |

`order_by=board` sorts a list the way the board does, for paging one column.

**`projectMembers`**

| Filter | Type |
|--------|------|
| `organization_project_role_id` | string |

**`accessGrants`**

| Filter | Type |
|--------|------|
| `grantee_type` | `Enums\Access\GranteeTypes` |
| `resource_type` | `Enums\Access\ResourceTypes` |
| `grantee_id`, `organization_project_id`, `organization_resource_bundle_id`, `resource_id` | string |

**`projectRoles`**: `alias`.

**`resourceBundleAttachments`**: `organization_project_id`; send it empty (`''`) for the
organization-wide attachments.

### Users

**`organizationUsers`**

| Filter | Type |
|--------|------|
| `can_be_invoiced` | bool |
| `can_be_invoicing` | bool |
| `can_be_payrolled` | bool |
| `can_use_backoffice` | bool |
| `email` | string |
| `kind` | `individual`, `organization`, `agent` |
| `organization_user_role_id` | string |
| `parent_organization_user_id` | string (the contacts right under it) |
| `created_at_from`, `created_at_to`, `updated_at_from`, `updated_at_to` | datetime (with `q`) |

**`userRoles`**: `manageable` (boolean), only the roles the caller may hand out, edit or delete.

### Organization Events

The `eventDestinations` list itself accepts only global filters. Its
`deliveries()` method and the read-only event-trail history accept the
following.

**`eventDestinations->deliveries()`**

| Filter | Type |
|--------|------|
| `organization_event_destination_id` | string |
| `event` | One or several `Enums\EventDelivery\TriggerEvent` values |
| `status` | `pending`, `success`, `failed`, `dropped`, `anomaly` |
| `created_at_from`, `created_at_to` | datetime |
| `updated_at_from`, `updated_at_to` | datetime |

**Event trails** (`eventTrails()` of each service that [has one](organization/event-trails.md))

| Filter | Type |
|--------|------|
| `subject_id` | string |
| `event_type` | One or several `Enums\EventTrail\EventType` values |
| `origin` | `back_office`, `client_portal`, `cron`, `webhook`, `system`; one value or several |
| `actor_organization_user_id` | string |
| `occurred_from`, `occurred_to` | datetime |

### Taxes

**`taxRates`**

| Filter | Type |
|--------|------|
| `organization_tax_class_id` | string |
| `has_eu_vat_properties` | bool |

**`taxRegistrations`**

| Filter | Type |
|--------|------|
| `country_code` | string |
| `scheme` | `vat_registered`, `small_business_domestic`, `small_business_cross_border`, `oss_union`, `oss_non_union`, `ioss`, `not_registered`, `micro_enterprise`, `profit_tax`, `self_employed_income`, `employer` |

**`taxEvents`**

| Filter | Type |
|--------|------|
| `direction` | `output`, `input` |
| `source_type` | `invoice`, `receipt`, `customs`, `bank_correction`, `authority`, `manual`, `baseline`, `cash_register_z_report` |
| `source_id` | string |
| `category` | `S`, `Z`, `E`, `AE`, `K`, `G`, `O`, `L`, `M`, `B` |
| `regime` | `accrual`, `cash` |
| `country_code` | string |
| `organization_tax_filing_period_id` | string |
| `is_reverse_charge` | bool |
| `tax_point_date_from`, `tax_point_date_to` | date |

**`taxFilingPeriods`**

| Filter | Type |
|--------|------|
| `status` | `open`, `closed`, `filed`, `submitted` |
| `organization_tax_filing_jurisdiction_id` | string |
| `organization_tax_type_id` | string |
| `period_start_from`, `period_start_to` | date |
| `period_end_from`, `period_end_to` | date |
| `is_liability_cleared` | bool |

**`taxFilingPeriodPayments`**

| Filter | Type |
|--------|------|
| `status` | `pending`, `cleared`, `failed` |
| `payment_type` | `payment`, `refund`, `advance`, `penalty`, `interest` |
| `payment_date_from`, `payment_date_to` | date |

**`taxReturnFiles`**

| Filter | Type |
|--------|------|
| `organization_tax_filing_period_id` | string |
| `return_key` | string |
| `country_code` | string |
| `source` | `written`, `uploaded` |

**`taxReturnCorrections`**

| Filter | Type |
|--------|------|
| `organization_tax_return_file_id` | string |
| `status` | `proposed`, `approved`, `dismissed`, `declared` |
| `source` | `detected`, `stated` |

### Accounting

**`accountants`**

| Filter | Type |
|--------|------|
| `user_id` | string |

**`accountingAccounts`**

| Filter | Type |
|--------|------|
| `code` | string |
| `code_starts_with` | string |
| `name` | string |
| `kind` | `asset`, `liability`, `equity`, `income`, `expense`, `asset_or_liability`, `off_balance` |
| `control_of` | `customers`, `suppliers`, `vat`, `bank` |
| `is_postable` | bool |
| `parent_organization_accounting_account_id` | string |

**`accountingAssets`**

| Filter | Type |
|--------|------|
| `kind` | `fixed_asset`, `low_value_item`, `goods_for_resale` |
| `class_code` | string |
| `disposed` | bool |
| `on` | date |

**`accountingBookFiles`**

| Filter | Type |
|--------|------|
| `book_document_kind` | `Accounting\BookDocumentKinds` |
| `format` | `pdf`, `csv` |
| `status` | `pending`, `cooldown`, `progressing`, `completed`, `error` |
| `retention` | `temporary`, `kept` |
| `origin` | `rendered`, `uploaded` |
| `is_standing` | bool |

**`accountingEntries`**

| Filter | Type |
|--------|------|
| `status` | `proposed`, `posted` |
| `origin` | `manual`, `rule`, `run` |
| `closing_kind` | `Accounting\ClosingKinds` |
| `document_number` | string |
| `organization_accounting_journal_id` | string |
| `organization_accounting_period_id` | string |
| `organization_accounting_account_id` | string |
| `entry_date_from`, `entry_date_to` | date |

**`accountingFiscalYears`**

| Filter | Type |
|--------|------|
| `bookkeeping_method` | `double_entry`, `single_entry` |
| `chart` | string |

**`accountingJournals`**

| Filter | Type |
|--------|------|
| `kind` | `sales`, `purchases`, `bank`, `cash`, `payroll`, `general`, `opening`, `closing` |

**`accountingPeriods`**

| Filter | Type |
|--------|------|
| `status` | `open`, `closed` |
| `organization_accounting_fiscal_year_id` | string |

**`accountingPostingRules`**

| Filter | Type |
|--------|------|
| `subject_type` | `bank_account`, `bank_transaction_cost_type`, `user` |
| `role` | `Accounting\PostingRoles` |

**`accountingProfitTaxAdjustments`**

| Filter | Type |
|--------|------|
| `organization_accounting_fiscal_year_id` | string |
| `kind` | string |
| `status` | `proposed`, `approved`, `dismissed` |
| `organization_accounting_account_id` | string |
| `adjusted_on_from`, `adjusted_on_to` | date |

**`accountingProfitTaxCarryforwards`**

| Filter | Type |
|--------|------|
| `kind` | string |

**`accountingSpreads`**

| Filter | Type |
|--------|------|
| `kind` | `depreciation`, `prepaid_expense`, `deferred_income` |
| `organization_accounting_entry_line_id` | string |

### Assets & Cash Registers

**`assets`**

| Filter | Type |
|--------|------|
| `organization_asset_place_id` | string |
| `organization_user_id` | string |
| `organization_asset_type_id` | string |
| `category` | `Asset\AssetCategories` |
| `purpose` | `own_use`, `rental`, `investment`, `sale` |
| `on` | date |
| `organization_invoice_id` | string |
| `has_inventory_number` | bool |
| `has_holder` | bool |
| `disposed` | bool |

**`assetCounts`**

| Filter | Type |
|--------|------|
| `counted_on_from`, `counted_on_to` | date |
| `organization_asset_place_id` | string |
| `holder_organization_user_id` | string |
| `approved` | bool |

**`assetMovements`**

| Filter | Type |
|--------|------|
| `moved_on_from`, `moved_on_to` | date |
| `kind` | `acquisition`, `transfer`, `handover`, `return`, `disposal` |
| `disposal_kind` | `sold`, `scrapped`, `lost`, `stolen`, `donated`, `consumed`, `returned_to_owner`, `returned_to_supplier` |
| `organization_asset_id` | string |
| `organization_asset_place_id` | string |
| `organization_user_id` | string |

**`assetPlaces`**

| Filter | Type |
|--------|------|
| `parent_organization_asset_place_id` | string |
| `responsible_organization_user_id` | string |

**`assetTypes`**

| Filter | Type |
|--------|------|
| `category` | `Asset\AssetCategories` |
| `organization_product_id` | string |

**`cashRegisters`**

| Filter | Type |
|--------|------|
| `organization_bank_account_id` | string |
| `organization_asset_place_id` | string |

**`cashRegisterZReports`**

| Filter | Type |
|--------|------|
| `organization_cash_register_id` | string |
| `issued_at_from`, `issued_at_to` | datetime |

### Engagement & Message Delivery

**`engagementEmails`**

| Filter | Type |
|--------|------|
| `kind` | `one_off`, `evergreen` |
| `status` | `draft`, `scheduled`, `sending`, `sent`, `cancelled`, `live`, `paused` |

**`engagementSequences`**

| Filter | Type |
|--------|------|
| `status` | `paused`, `live` |
| `organization_engagement_list_id` | string |

**`engagementOptOuts`**

| Filter | Type |
|--------|------|
| `email` | string |
| `organization_user_id` | string |
| `organization_prospect_id` | string |

**`messageDeliveries`**

| Filter | Type |
|--------|------|
| `channel` | `email`, `sms` |
| `purpose` | `Organization\NotificationEventTypes` |
| `status` | `MessageDelivery\MessageDeliveryStatuses` |
| `subject_type` | string |
| `subject_id` | string |
| `notification_log_type` | `notification`, `invoice`, `proposal`, `report`, `contract_signature` |
| `notification_log_id` | string |
| `dispatch_id` | string |
| `organization_api_credential_id` | string |

**`messageSuppressions`**

| Filter | Type |
|--------|------|
| `channel` | `email`, `sms` |
| `recipient` | string |

### Data Export

**`dataExports`**

| Filter | Type |
|--------|------|
| `type` | `full`, `accounting_saga`, `working_time_timesheet`, `payroll_handoff`, `app_access` |

### Blocked Identifiers

**`blockedIdentifiers`**

| Filter | Type |
|--------|------|
| `source` | `organization` (default), `platform`, `all` |
| `type` | array of `email`, `email_domain`, `phone_number` |

### Catalog

**`products`**

| Filter | Type |
|--------|------|
| `is_sold` | boolean |
| `name`, `description` | string |

### Name / Title / Description Only

These accept the record's own label fields alongside the global filters. Which pair applies
depends on what the resource calls its label:

| Service | Filters |
|---------|---------|
| `prospectStages` | `title`, `description`, `organization_prospect_pipeline_id` |
| `prospectPipelines`, `contractStatuses`, `taskStages`, `resourceBundles` | `title`, `description` |
| `taxClasses` | `name`, `description`, `retired` |
| `bankTransactionCostTypes` | `title` |
| `helpdeskConversations` | `state`, `organization_helpdesk_inbox_id`, `assigned_organization_helpdesk_teammate_id`, `organization_helpdesk_team_id`, `assignment` (`mine`, `unassigned`, `all`), `waiting_on` (`team`, `customer`), `reply_due` (`due_soon`, `overdue`), `has_unread`, `priority`, `source`, `contact_email`, `contact_organization_user_id`, `contact_organization_prospect_id`, `organization_project_id` |
| `helpdeskConversationMessages` | `type` |
| `helpdeskInboxes`, `helpdeskInboundEmailRules`, `helpdeskProactiveMessages` | `is_active`, `organization_helpdesk_inbox_id` |
| `helpdeskTeammates` | `is_available`, `organization_helpdesk_team_id` |
| `helpdeskTeams` | `organization_helpdesk_teammate_id` |
| `helpdeskInboundEmails` | `interpretation`, `category`, `organization_helpdesk_inbox_id`, `organization_helpdesk_conversation_id`, `processed` |
| `helpdeskVisitors` | `identified`, `blocked` |

`helpdeskConversations` also take `order_by=reply_urgency`: highest priority first, then the earliest
reply deadline, then the longest wait.

### Services with Global Filters Only

The following services accept only global filters (q, q_in, ids, page, limit, order_by, order, deleted, tag_ids):

`aiAgents`, `bankAccounts`, `contractPrefixes`, `emailPreviews`, `engagementLists`, `eventDestinations`, `files`, `notifications`, `receiptPrefixes`, `serviceIntegration`, `stripeWebhookCallbacks`, `tags`, `taxFilingJurisdictions`, `taxTypes`, `tenantBillingInvoices`

The API reads only `page` and `limit` on `apiCredentials`, and `page`, `limit` and `deleted` on `reportSchemaFields`.

**`tenantBillingPaymentMethods`**: `payment_provider`, `type`, `origin`, `status`, `is_default`.

**`organizations`**: `created_at_from`, `created_at_to`, `updated_at_from`, `updated_at_to` and their `_strict` variants (`created_at_from_strict`, …), which exclude the bound itself.
