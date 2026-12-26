# Changelog

All notable changes to `enlivy/enlivy-php` are documented here. This project
adheres to [Semantic Versioning](https://semver.org/).

## [5.0.0] - 2026-12-26

The books, assets, cash registers, marketing email and tax returns join the SDK. A person's identity is kept
as documents, and a contact says what it is. Branding lives on the organization and its projects. New guides: [Accounting](docs/organization/accounting.md),
[Assets](docs/organization/assets.md), [Cash Registers](docs/organization/cash-registers.md),
[Engagement](docs/organization/engagement.md), [Message Deliveries](docs/organization/message-deliveries.md),
[Return Files](docs/organization/taxes.md#return-files), [Identity Documents](docs/organization/users.md#identity-documents),
[Moving a Schedule to Enlivy](docs/organization/billing-packages.md#moving-a-schedule-to-enlivy).
What to change on your side is in [UPGRADING](UPGRADING.md).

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

## [4.2.0] - 2026-10-28

Apps, as a developer's own tools reach them: register, revise and publish an App, install it or ask an
organization to, and the drafts an agent makes. Refusals carry a code and facts. Administering installed
Apps and arranging pages is the dashboard's and stays out of the SDK. New docs:
[Apps](docs/organization/apps.md), [Developer Apps](docs/developer-apps.md), [Errors](docs/errors.md).
See [UPGRADING](UPGRADING.md).

### Added

- `userApps`: list, retrieve, `register`, `validate`, `submitRevision`, `publishRevision`, `createOAuthClient`, `attachOAuthClient`, `rotateOAuthClientSecret`, `detachOAuthClient`, `webhookSecret`, `rotateWebhookSecret`, `installRequests`
- `appRegistrationRequests`: list, retrieve, `create`, `validate`, `cancel`, `claim`
- `appInstallations->create()` and `appInstallRequests->create()`, for an App the caller develops, with an OAuth token holding `apps:develop`
- `frontend->appProviderKeys()`; `discovery->apps()`, `appsSection()`, `appsSchema()`
- `oauthTokens->deviceCode()` starts a device sign-in
- `reports->download()`, portal `reports->download()`, portal `projectMembers->reportRecipients()`
- `reports->email()`, `organizationUsers->recapEmail()`, `reportNotificationLogs` (list/retrieve/delete/restore) with filters `organization_report_id`, `types`, `created_at_from` / `created_at_to` and includes `report`, `organization`, `deleted_by_user`
- `eventDestinations->rotateSecret()`; `EventDestination::$sealed_signing_secret`, `$signing_secret_rotated_at`, `$organization_app_installation_id`; `recipient_key` on `create()` and `rotateSecret()`
- `ApiException::getRefusalCode()`, `getFacts()` and `isConflict()`
- `organizations` include `email_sending`; `organizationUsers->access()` rows carry `granted_by`; `organizationUsers->reportsOverview()` takes `role`
- Resources `Organization\AppInstallation`, `Organization\AppInstallRequest`, `UserApp`, `UserAppRevision`, `AppRegistrationRequest`, `Organization\ReportNotificationLog`
- Enums `Apps\{Distributions, InstallationStatuses, ConnectionStatuses, CapabilityHolders, InstallRequestStatuses, RegistrationRequestStatuses, WidgetStatuses, LifecycleEvents, ProviderAccessRefusals}`, `PageLayout\Pages`, `Report\Roles`, `Report\NotificationLogTypes`, `Analytics\SettlementStatuses`; `EventDelivery\DestinationType::APP`, `ExportData\Types::APP_ACCESS`

### Changed

- An event destination's `signing_secret` is answered only by `create()` and `rotateSecret()`; every other read leaves it null
- The reports include `links` answers each linked record as a summary (`entity`, `id`, `reference`, `title`, `status`, `meta`, `opens`) instead of `type` and `id`
- A refused organization call answers `error.code` `route_denied` with `denied_by`, `required_abilities` and `required_scopes`; `meta` still repeats `denied_by`
- Analytics sums carry `settlement_status`; the frontend payload names the set `analytics.settlement_statuses`

### Deprecated

- `Enums\Analytics\StandardStatuses`: use `Analytics\SettlementStatuses`

## [4.1.0] - 2026-10-16

Every include and filter name the SDK accepts now matches what the API accepts for that endpoint.
See [UPGRADING](UPGRADING.md).

### Added

- `organizations` includes `tenant_billing`, `tenant_billing.credits`, `tenant_billing.usage_stats` and `tenant_billing.billing_schedule`, and the `created_at_*_strict` / `updated_at_*_strict` filters
- `tenantBillingInvoices` includes `reversal_invoices`, `parent_invoice` and `organization_tasks`
- `invitationCodes->referrals()` and `referralsForCode()` include `organizations`
- Filters: `tenantBillingPaymentMethods` `payment_provider`, `type`, `origin`, `status`, `is_default`; `billingPackages` `name`, `description`; `organizationUsers` `status` and the `created_at` / `updated_at` ranges; `projectRoles` `alias`; `reportSchemas`, `guidelines` and `playbooks` `id`

### Changed

- An endpoint that accepts a different include set than the rest of its service is checked against its own: `invoiceNetworkExchanges->list()` and `update()` (`LIST_INCLUDES`), the referral lists (`REFERRAL_INCLUDES`), and guideline and playbook revisions, both boards, user activity, bank balance and tenant-billing state (none)

### Removed

- `organizations` includes `credits`, `remaining_credits` and `membership_features`, which the API no longer serves
- `bankTransactions` filter `is_connected`, which the API no longer applies; use `state`
- Filters the path already sets: `invitationCodes` `user_id`, `projectMembers` and `projectProspectStages` `organization_project_id`, `userAddresses` `organization_user_id`

## [4.0.1] - 2026-10-16

### Fixed

- `reportSchemaFields`, `projectMembers` and `taxFilingPeriodPayments` return their resource (`ReportSchemaField`, `ProjectMember`, `TaxFilingPeriodPayment`) from create, retrieve, update, delete and restore instead of throwing a `TypeError`, and type the items of their lists

## [4.0.0] - 2026-10-16

Portal access moves into one model: access grants name who, where and what, project roles replace the
fixed member role, and resource bundles attach to projects or the whole organization. Reports gain a
kind, a lifecycle, a recipient and links. Major: the per-module permission services are gone.
New docs: [Portal Access](docs/organization/portal-access.md). See [UPGRADING](UPGRADING.md).

### Removed

- `projectPermissionGuidelines`, `projectPermissionPlaybooks`, `projectPermissionReports` and `projectPermissionPipelines`
- `resourceBundlePermissionGuidelines`, `resourceBundlePermissionPlaybooks` and `resourceBundlePermissionReports`
- `projects->attachBundle()` and `projects->detachBundle()`
- `Enums\Project\MemberRoles` and `Enums\ReportSchema\Types`
- `ProjectMember::$member_role`, `ReportSchema::$type`, the projects include `project_resource_bundles` and the project members filter `member_role`
- `organization_user_abilities_by_project_id` and `allowed_for_organization_project_ids` on portal report schemas, playbooks and guidelines, and the portal project includes `available_report_schemas`, `available_playbooks` and `available_guidelines`

### Added

- `accessGrants` (list/retrieve/create/update/delete) and the `AccessGrant` resource
- `projectRoles` (list/retrieve/create/update/delete) and the `ProjectRole` resource
- `resourceBundleAttachments` (list/create/delete) and the `ResourceBundleAttachment` resource
- `organizationUsers->access()`: what a person may do in the portal
- `ProjectMember::$organization_project_role_id`, include `organization_project_role` and filter `organization_project_role_id`
- Projects include `resource_bundle_attachments`; user roles filter `manageable`
- Report schema `kind`, `acknowledgement` and `kind_locked`, and filter `kind`
- Report `status`, `acknowledgement`, `awaiting_acknowledgement`, `period_from`, `period_to`, `recipient_organization_user_id`, `organization_task_id`, `worked_minutes`, `submitted_at`, `acknowledged_at`, `acknowledged_by_organization_user_id`, and on the portal `can_edit`, `can_edit_until` and `can_acknowledge`
- Report filters `kind`, `status`, `awaiting_acknowledgement`, `recipient_organization_user_id`, `organization_task_id`, `linked_type` and `linked_id`
- Report includes `organization_task`, `recipient_organization_user`, `acknowledged_by_organization_user`, `links`, `schema_snapshot` and `author_portal_access`
- Portal `reports->acknowledge()`; portal `access` on report schemas, playbooks, guidelines and projects
- Portal lists of report schemas, playbooks and guidelines take `access_ability` and `access_project_id`; the portal report list takes the report filters above
- `Task::$requested_report_schema_id`
- Enums `Access\GranteeTypes`, `Access\ResourceTypes`, `Report\Statuses`, `ReportSchema\Kinds`, `ReportSchema\Requirements`, and `TenantBilling\MeteredDomains::REPORT_SCHEMA`

### Changed

- Portal reports, report schemas, playbooks, guidelines and projects check their includes before sending
- Nobody hands out more than they hold: assigning a role needs every ability it holds, and changing a role's abilities needs holding them and not holding that role (`422` otherwise)
- The Reports pack caps report schemas

### Fixed

- Reports accept the `report_schema.report_schema_fields` include, and playbooks `procedure_process_steps_files` and `procedure_files`

### Docs

- A person's summary documents its open, overdue and period money figures and `periods`

## Earlier releases

The full notes of each are in the
[changelog at 4.2.0](https://github.com/enlivy/enlivy-php/blob/4.2.0/CHANGELOG.md).

| Version | Date | What it brought |
|---|---|---|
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
| 2.3.0 | 2026-07-23 | Billing schedules created from a package |
| 2.2.0 | 2026-07-20 | E-invoicing status and document type |
| 2.1.0 | 2026-07-20 | Payment method binding and integration keys |
| 2.0.0 | 2026-07-19 | **Breaking.** Tax compliance, invoice refunds and schedules from proposals |
| 1.1.0 | 2026-06-29 | Subscription cycle lengths and customer self-service |
| 1.0.0 | 2026-06-12 | **Breaking.** First stable release; webhooks become event destinations |
| 0.2.0 | 2026-05-18 | Tenant billing and invoice charging |
| 0.1.0 and earlier | | See the Git tags |
