# Using Includes (Eager Loading)

Most Enlivy API endpoints support the `include` parameter to eager-load related resources in a single request. The SDK validates includes client-side before sending the request.

## Basic Usage

```php
// Array format (recommended: IDE autocomplete via constants)
$invoice = $client->invoices->retrieve('org_inv_xxx', [
    'include' => ['sender_user', 'receiver_user', 'line_items'],
]);

// Comma-separated string format
$invoice = $client->invoices->retrieve('org_inv_xxx', [
    'include' => 'sender_user,receiver_user,line_items',
]);

// Works on list, retrieve, create and update. Most deletes and restores answer a status, with nothing to include
$invoices = $client->invoices->list([
    'include' => ['sender_user', 'receiver_user'],
    'limit' => 25,
]);
```

## Validation

The SDK validates includes before sending the request. Invalid includes throw an `InvalidArgumentException`:

```php
use Enlivy\Exception\InvalidArgumentException;

try {
    $client->invoices->list([
        'include' => ['nonexistent_relation'],
    ]);
} catch (InvalidArgumentException $e) {
    // "Invalid include(s): nonexistent_relation. Available includes for this resource: bank_account, invoice_prefix, ..."
    echo $e->getMessage();
}
```

A few endpoints accept a different set than the rest of their service, and the SDK checks those too: `guidelines` and `playbooks` revisions, `prospects->board()`, `prospectPipelines->board()`, `organizationUsers->activity()`, `bankAccounts->balance()` and `tenantBilling->state()` take no includes.

## Referencing Available Includes

Each service exposes its valid includes as a constant:

```php
// Check what includes are available
$available = $client->invoices::AVAILABLE_INCLUDES;
// ['bank_account', 'invoice_prefix', 'sender_user', 'receiver_user', ...]
```

## Reading an Include

An included record or list is under `data`: `$invoice->receiver_user->data->name`. So read through it
(`tag_ids` and the computed includes noted below arrive bare):

```php
$task = $client->tasks->retrieve('org_task_xxx', [
    'include' => ['organization_task_stage', 'organization_task_participants'],
]);

echo $task->organization_task_stage?->data->title_lang_map['en'];

foreach ($task->organization_task_participants->data as $participant) {
    echo $participant->role;
}
```

A single relation that is missing arrives as `null` rather than a wrapper, and so does a list the
reader may not view (a task's `organization_invoices`, say); an empty list otherwise arrives as an
empty `data`.

Phases (of schedules and payment plans) and proposal payments carry their `line_items` by themselves: ask for `phases`, and
read `$phase->line_items->data`.

## Virtual Includes

Some resources support virtual (dot-notation) includes that load nested relationships:

```php
// Reports: include schema AND its fields in one request
$report = $client->reports->retrieve('org_rep_xxx', [
    'include' => ['report_schema', 'report_schema.report_schema_fields'],
]);

// Playbooks: include procedure files
$playbook = $client->playbooks->retrieve('org_playb_xxx', [
    'include' => ['procedure_process_steps_files', 'procedure_files'],
]);
```

## Available Includes by Service

### Invoicing

| Service | Includes |
|---------|----------|
| `invoices` | `bank_account`, `invoice_prefix`, `sender_user`, `receiver_user`, `receiver_user_address`, `line_items`, `receipts`, `deleted_by_user`, `party_locales`, `tag_ids`, `taxes`, `network_exchange`, `contract`, `charge_logs`, `latest_charge_log`, `reversal_invoices`, `parent_invoice`, `organization_tasks`, `settlement`¹, `organization_currency_value`¹, `billing_schedule`¹, `proposal`¹, `tax_threshold`¹, `books`¹, `tax_treatment`¹ |
| `invoices` (event trails) | `changes`, `actor_organization_user`, `charge_log` |
| `invoicePrefixes` | `organization`, `organization_project`, `deleted_by_user` |
| `invoiceChargeLogs` | `invoice`, `payment_method`, `initiated_by_organization_user` |
| `invoiceNetworkExchanges` | `organization`, `parsed_data`, `tax_mapping`¹, `recording_suggestions`¹, `invoice`, `tag_ids` |
| `invoiceNotificationLogs` | `deleted_by_user`, `organization`, `message_deliveries` |
| `proposalNotificationLogs` | `deleted_by_user`, `organization`, `proposal`, `message_deliveries` |
| `reportNotificationLogs` | `deleted_by_user`, `organization`, `report`, `message_deliveries` |
| `invoiceScheduledReminders` | _(none: rows are projected, not stored)_ |
| `receipts` | `organization`, `invoice`, `bank_account`, `sender_user`, `receiver_user`, `deleted_by_user`, `tag_ids`, `taxes`, `contract`, `receipt_prefix`, `bank_transactions`¹, `books`¹, `bank_transactions.connection_entities`¹ |
| `receipts` (event trails) | `changes`, `actor_organization_user`, `charge_log` |
| `receiptPrefixes` | `organization`, `receipts`, `deleted_by_user` |

¹ Read with one record: `list()` refuses it before sending the request. `invoiceNetworkExchanges->update()` refuses its two as well.

`message_deliveries` on a notification log answers each email or text sent for it, see [Message Deliveries](organization/message-deliveries.md).

### CRM

| Service | Includes |
|---------|----------|
| `prospects` | `organization`, `organization_prospect_stage`, `linked_organization_user`, `assigned_organization_user`, `assigned_organization_project`, `source_referrer_organization_user`, `created_by_user`, `deleted_by_user`, `proposals`, `organization_tasks` |
| `prospectActivities` | `organization`, `organization_prospect`, `performed_by_organization_user`, `organization_report`, `organization_file`, `organization_prospect_stage_path`, `created_by_user`, `deleted_by_user` |
| `prospectStages` | `organization`, `deleted_by_user`, `paths`, `pipeline` |
| `prospectPipelines` | `organization`, `deleted_by_user`, `stages` |

### Contracts

| Service | Includes |
|---------|----------|
| `contracts` | `organization`, `parent_contract`, `sender_user`, `receiver_user`, `file`, `contract_status`, `deleted_by_user`, `contract_chapters`, `contract_parties`, `contract_prefix` |
| `contractSignatures` | `deleted_by_user`, `organization`, `organization_contract`, `evidence_authentication`, `evidence_consent`, `evidence_signature_biometrics`, `sign_session_url` |
| `contractSignatureNotificationLogs` | `organization_contract`, `organization_contract_signature`, `organization`, `message_deliveries` |
| `contractStatuses` | `organization`, `deleted_by_user` |
| `contractPrefixes` | `organization`, `deleted_by_user` |

### Users & Roles

| Service | Includes |
|---------|----------|
| `organizationUsers` | `organization`, `user_role`, `parent_organization_user`, `deleted_by_user`, `tag_ids`, `primary_bank_account`, `bank_accounts`, `identity_documents` |
| `userRoles` | `organization`, `user_role`, `deleted_by_user`, `tag_ids` |
| `accessGrants` | `organization`, `organization_project`, `organization_resource_bundle`, `grantee_user_role`, `grantee_project_role`, `grantee_person` |
| `userAddresses` | `organization`, `organization_user`, `deleted_by_user` |
| `userIdentityDocuments` | `organization_user` |
| `userPaymentMethods` | `organization_user`, `stripe_data`, `created_by_user`, `deleted_by_user` |
| `userBankAccounts` | `organization_user` |
| `userClientPortalSessions` | `organization`, `organization_user` |

### Projects

| Service | Includes |
|---------|----------|
| `projects` | `deleted_by_user`, `organization`, `tag_ids`, `resource_bundles`, `resource_bundle_attachments`, `branding_logo_file`, `branding_icon_file` |
| `projectMembers` | `deleted_by_user`, `organization`, `organization_project`, `organization_project_role`, `organization_user` |
| `projectRoles` | `organization` |
| `projectProspectStages` | `organization`, `organization_project`, `organization_prospect_stage` |

### Products & Banking

| Service | Includes |
|---------|----------|
| `products` | `organization`, `deleted_by_user`, `tag_ids`, `tax_class` |
| `bankAccounts` | `organization`, `deleted_by_user`, `tag_ids`, `bank_account_data_account_detail`, `bank_account_data_bridge` |
| `bankTransactions` | `organization`, `bank_account`, `connection_entities`, `cost_type`, `deleted_by_user`, `tag_ids`, `tax_filing_period_payments`, `connection_entities.created_by_user`, `connection_entities.deleted_by_user`, `books`¹, `payment_candidates`¹ |
| `bankTransactionCostTypes` | `organization`, `deleted_by_user`, `tag_ids` |
| `billingSchedules` | `sender_user`, `receiver_user`, `contract`, `billing_package`, `subscription_term`, `deleted_by_user`, `payments`, `phases`, `organization_user_payment_method`, `next_payment`¹, `payments.invoice`¹, `payments.receipt`¹, `payments.payslip`¹ |
| `checkoutSessions` | `receiver_user`, `billing_package`, `billing_schedule`, `invoice`, `proforma_invoice` |
| `billingSchedules` (event trails) | `changes`, `actor_organization_user`, `charge_log` |

### Tax

| Service | Includes |
|---------|----------|
| `taxClasses` | `organization`, `tax_rates_overview`, `eu_consumer_rates`¹ |
| `taxRates` | `organization`, `organization_tax_class`, `locations` |
| `taxTypes` | `organization` |
| `taxFilingJurisdictions` | `organization` |
| `taxRegistrations` | `organization` |
| `taxEvents` | `organization`, `tax_filing_jurisdiction`, `tax_type`, `tax_filing_period` |
| `taxFilingPeriods` | `organization`, `tax_filing_jurisdiction`, `tax_type`, `payments`, `tax_registration` |
| `taxFilingPeriodPayments` | `organization`, `tax_filing_period`, `bank_account` |
| `taxReturnFiles` | `organization`, `tax_filing_period`, `corrects`, `filings`, `created_by_user` |
| `taxReturnCorrections` | `organization`, `tax_return_file`, `declared_in_tax_return_file`, `created_by_user`, `approved_by_user`, `dismissed_by_user` |

`taxReturnFiles->filings()` and `createFiling()` take `organization`, `tax_return_file`, `recorded_by_user`.

### Accounting

| Service | Includes |
|---------|----------|
| `accountants` | `user` |
| `accountingAccounts` | `parent_organization_accounting_account` |
| `accountingAssets` | `organization`, `organization_accounting_account`, `organization_accounting_spread`, `organization_asset`, `organization_accounting_spread.releases`¹ |
| `accountingAssetCosts` | `organization`, `organization_accounting_asset` |
| `accountingBookFiles` | `organization`, `organization_accounting_fiscal_year`, `created_by_user`, `deleted_by_user` |
| `accountingEntries` | `organization_accounting_journal`, `organization_accounting_period`, `lines`, `reverses_organization_accounting_entry`, `reversed_by_organization_accounting_entry` |
| `accountingFiscalYears` | _(none)_ |
| `accountingJournals` | `organization` |
| `accountingOpeningImports` | `organization`, `organization_accounting_fiscal_year`, `organization_accounting_entry`, `created_by_user` |
| `accountingPeriods` | `organization_accounting_fiscal_year`, `sign_offs` |
| `accountingPostingRules` | `organization`, `organization_accounting_account` |
| `accountingProfitTaxAdjustments` | `organization`, `organization_accounting_fiscal_year`, `organization_accounting_account`, `organization_accounting_entry` |
| `accountingProfitTaxCarryforwards` | `organization`, `organization_tax_return_file` |
| `accountingSpreads` | `organization`, `organization_accounting_asset`, `organization_accounting_entry_line`, `release_organization_accounting_account`, `held_organization_accounting_account`, `releases`¹ |

### Assets & Cash Registers

| Service | Includes |
|---------|----------|
| `assets` | `organization_asset_type`, `purposes`, `organization_invoice`, `organization_invoice_line_item`, `created_by_user`, `deleted_by_user` |
| `assetCounts` | `lines`, `organization_asset_place`, `holder_organization_user`, `movements`, `approved_by_user`, `created_by_user`, `book_quantities`¹, `lines.organization_asset`¹ |
| `assetMovements` | `lines`, `from_organization_asset_place`, `to_organization_asset_place`, `from_organization_user`, `to_organization_user`, `created_by_user`, `lines.organization_asset` |
| `assetPlaces` | `parent_organization_asset_place`, `responsible_organization_user`, `created_by_user`, `deleted_by_user` |
| `assetTypes` | `organization_product`, `created_by_user`, `deleted_by_user` |
| `cashRegisters` | `organization_bank_account`, `organization_asset_place`, `created_by_user`, `deleted_by_user` |
| `cashRegisterZReports` | `taxes`, `lines`, `organization_cash_register`, `created_by_user`, `deleted_by_user` |

A movement's `create()` and `acknowledge()` take no `lines.organization_asset`.

### Engagement

| Service | Includes |
|---------|----------|
| `engagementEmails` | `lists`, `organization_project`, `reply_inbox`, `stats`¹, `created_by_user`, `sent_by_user`, `deleted_by_user` |
| `engagementLists` | `rules`, `created_by_user`, `deleted_by_user` |
| `engagementOptOuts` | `organization_user`, `organization_prospect` |
| `engagementSequences` | `list`, `steps`, `stats`¹, `reply_readiness`¹, `created_by_user`, `deleted_by_user`, `steps.engagement_email` |

`engagementEmails->recipients()` takes `sent_to_organization_user`, `sent_to_organization_prospect`, and `engagementSequences->enrollments()` `organization_user`, `organization_prospect`.

### Support

| Service | Includes |
|---------|----------|
| `helpdeskConversations` | `organization`, `inbox`, `organization_project`, `visitor`, `assigned_teammate`, `team`, `contact_organization_user`, `contact_organization_prospect`, `messages`, `attachments`, `participants`, `reads`, `merged_into`, `continued_from`, `tag_ids`, `deleted_by_user`, `lifecycle`, `engagement_email` |
| `helpdeskConversationMessages` | `organization`, `conversation`, `author_organization_user`, `author_organization_prospect`, `attachments`, `deliveries` |
| `helpdeskConversationAttachments` | `organization`, `conversation`, `message`, `visitor`, `uploaded_by_user` |
| `helpdeskConversationParticipants` | `organization`, `conversation`, `organization_user`, `organization_prospect` |
| `helpdeskInboxes` | `organization`, `organization_project`, `team`, `owner_teammate`, `default_teammate`, `organization_api_credential`, `deleted_by_user` |
| `helpdeskTeammates` | `organization`, `organization_user`, `owned_inboxes` |
| `helpdeskTeams` | `organization`, `members`, `deleted_by_user` |
| `helpdeskSettings` | `organization`, `inbox_defaults` |
| `helpdeskInboundEmails` | `organization`, `inbox`, `organization_api_credential`, `blocked_identifier`, `conversation`, `message`, `content`, `headers`, `trust_assessment` |
| `helpdeskInboundEmailRules` | `organization`, `inbox`, `deleted_by_user` |
| `helpdeskProactiveMessages` | `organization`, `inbox`, `sender_teammate`, `deleted_by_user` |
| `helpdeskVisitors` | `organization`, `organization_user`, `organization_prospect`, `events` |
| `bankAccountStatements` | `organization`, `bank_account`, `uploaded_by_user`, `deleted_by_user` |

On the portal lane, a customer's conversation offers only `messages`, and a message always carries
its `attachments`.

`helpdeskInboundEmails` withholds `content` (and with it `content_type`), `headers` and
`trust_assessment` until they are asked for by name; each reads null otherwise, and `content` also
reads null once the stored body has aged out. A conversation's
`lifecycle` and the settings' `inbox_defaults` work the same way. None of these arrive wrapped in
`data`.

### Payroll & Reports

| Service | Includes |
|---------|----------|
| `payslips` | `deleted_by_user`, `organization`, `organization_employment`, `lines`, `receiver_user`, `sender_user`, `books`¹ |
| `employments` | `organization`, `organization_user`, `organization_contract`, `organization_employment_jurisdictions`, `organization_employment_agreements`, `deleted_by_user` |
| `workingTimeTerms` | `organization`, `organization_employment`, `deleted_by_user` |
| `workingTimeDays` | `organization`, `organization_employment`, `organization_working_time_day_breaks` |
| `reports` | `organization`, `report_schema`, `organization_user`, `organization_user_role`, `deleted_by_user`, `organization_project`, `organization_task`, `recipient_organization_user`, `acknowledged_by_organization_user`, `links`, `schema_snapshot`, `author_portal_access`, `report_schema.report_schema_fields` |
| `reportSchemas` | `organization`, `report_schema_fields`, `deleted_by_user` |
| `resourceBundles` | `organization` |
| `resourceBundleAttachments` | `organization_project`, `organization_resource_bundle` |
| `reportSchemaFields` | `report_schema`, `deleted_by_user` |

### Content & Tasks

| Service | Includes |
|---------|----------|
| `files` | `organization`, `deleted_by_user`, `uploaded_by_user`, `tag_ids` |
| `guidelines` | `deleted_by_user`, `organization`, `organization_owner_user`, `organization_project`, `tag_ids` |
| `playbooks` | `organization`, `procedure_organization_owner_user`, `deleted_by_user`, `organization_project`, `parent_organization_playbook`, `tag_ids`, `procedure_process_steps_files`, `procedure_files` |
| `tasks` | `created_by_organization_user`, `completed_by_organization_user`, `cancelled_by_organization_user`, `deleted_by_user`, `organization`, `parent_organization_task`, `organization_project`, `organization_task_stage`, `organization_task_participants`, `organization_invoices`, `organization_prospects`, `related_organization_tasks`, `organization_files`, `tag_ids` |
| `taskStages` | `organization`, `deleted_by_user` |
| `taskComments` | `author_organization_user`, `deleted_by_user` |
| `reusableContent` | `organization` |

`tasks->board()` takes the `tasks` includes and applies them to every card. `tasks->feed()` always
carries each comment's author and each event's changes and actor. `tasks->follow()` answers with a
participant row, whose includes are `TaskService::PARTICIPANT_INCLUDES`, and
`tasks->notifications()` takes the `notifications` includes. A task's `organization_invoices` and `organization_prospects`,
and the `organization_tasks` on an invoice or prospect, read null for someone who may not view
that kind of record.

### Other

| Service | Includes |
|---------|----------|
| `tags` | `organization`, `deleted_by_user` |
| `blockedIdentifiers` | `organization` |
| `eventDestinations` | `organization`, `deleted_by_user`, `event_subscriptions`, `event_deliveries` |
| `billingPackages` | `organization`, `project`, `groups`, `payment_plans`, `contract_templates`, `created_by_user`, `deleted_by_user`, `expired_by_user`, `subscription_terms` |
| `proposals` | `organization`, `project`, `billing_package`, `billing_package_payment_plan`, `subscription_term`, `payments`, `proposal_contracts`, `billing_schedule`, `invoice`, `proforma_invoice`, `prospect`, `receiver_user`, `sender_user`, `created_by_user`, `deleted_by_user`, `expired_by_user`, `stage_detail` |
| `tenantBilling` | `billing_schedule`, `credits`, `usage_stats` |
| `tenantBillingInvoices` | `receiver_user`, `receiver_user_address`, `line_items`, `receipts`, `party_locales`, `taxes`, `charge_logs`, `latest_charge_log`, `reversal_invoices`, `parent_invoice` |
| `tenantBillingPaymentMethods` | `organization_user`, `stripe_data`, `created_by_user`, `deleted_by_user` |
| `apiCredentials` | `organization` |
| `notifications` | `organization`, `sent_to_organization_user`, `sent_by_user`, `subjects`, `message_deliveries` |

### Customer Portal

The portal lane offers a narrower set, and the API refuses (`422`) any include a portal route does not
list. The SDK checks them on every method that takes `include`;
`$portal->billingPackages->claim()` takes the proposal set:

| Portal service | Includes |
|---------|----------|
| `invoices` | `bank_account`, `invoice_prefix`, `line_items`, `sender_user`, `receiver_user`, `receiver_user_address`, `receipts`, `contract`, `charge_logs`, `latest_charge_log` |
| `receipts` | `invoice`, `bank_account`, `sender_user`, `receiver_user`, `contract`, `bank_transactions.connection_entities` |
| `contracts` | `sender_user`, `receiver_user`, `file`, `contract_status`, `contract_chapters`, `contract_parties`, `contract_prefix`, `abilities` |
| `proposals` | `billing_package`, `subscription_term`, `payments`, `payments.line_items`, `proposal_contracts`, `stage_detail`, `invoice`, `proforma_invoice`, `receiver_user`, `sender_user` |
| `reports` | `report_schema`, `organization_user`, `organization_project`, `recipient_organization_user`, `links`, `schema_snapshot`, `report_schema.report_schema_fields` |
| `reportSchemas` | `report_schema_fields` |
| `playbooks` | `tag_ids`, `procedure_process_steps_files`, `procedure_files` |
| `guidelines` | `tag_ids` |
| `helpdeskConversations` | `messages`, `lifecycle` |
| `projects` | `deleted_by_user`, `organization`, `tag_ids`, `access`, `available_pipelines` |
| `profile` | `organization`, `user_role`, `deleted_by_user`, `tag_ids`, `primary_bank_account`, `bank_accounts`, `identity_documents` |
| `payslips` | `lines` |
| `networkExchanges` | `organization`, `parsed_data`, `invoice`, `tag_ids` |
| `billingPackages` | `organization`, `project`, `groups`, `payment_plans`, `subscription_terms`, `contract_templates`, `created_by_user`, `deleted_by_user`, `expired_by_user` |
| `billingSchedules` | `phases`, `payments`, `sender_user`, `receiver_user`, `subscription_term`, `payments.invoice`, `payments.receipt`, `payments.payslip` |
| `prospects` | `organization_prospect_stage`, `assigned_organization_user` |
| `pipelines` | `stages`, `stages.paths` |
| `prospectActivities` | `performed_by_organization_user`, `organization_prospect_stage_path` |
| `projectMembers` | `organization_user` |

The names with a dot are the only nested paths the portal accepts. A portal project always carries `access` and
`available_pipelines`.

### Global Services

| Service | Includes |
|---------|----------|
| `organizations` | `schema`, `user_abilities`, `own_organization_user_id` (the id of the caller's own contact there, null where they have none), `settings`, `deleted_by_user`, `branding_icon`, `branding_logo`, `tenant_billing`, `tenant_billing.credits`, `tenant_billing.usage_stats`, `tenant_billing.billing_schedule`, `email_sending`, `sms_sending` |
| `dataExports` | (no includes) |
| `users` (global) | `organizations` |
| `aiAgents` | `deleted_by_user` |
| `invitationCodes` | `deleted_by_user`; `referrals()` and `referralsForCode()` take `organizations` |
| `userApps`, `appRegistrationRequests` | (no includes) |
| `appInstallations`, `appInstallRequests` | (no includes) |
