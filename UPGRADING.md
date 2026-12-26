# Upgrading to 5.0.0

What to change on your side, coming from 4.2.0. No alias is kept for an old name: the API refuses it.
What is new is in the [changelog](CHANGELOG.md).

You have work to do if you:

- read or write a person's identity numbers, `information` or passport: [Identity documents](#identity-documents)
- use `exportData`: [Data exports](#data-exports)
- brand a helpdesk inbox or an invoice series: [Branding](#branding)
- use a name in [Renamed and removed](#renamed-and-removed), or an email setting in
  [Settings that moved](#settings-that-moved)

Everyone reads [Answers that changed](#answers-that-changed): a few calls answer differently.

## Identity documents

A person's identity is kept as documents, one record each. Nothing changes for a company.

| Before | After |
|---|---|
| `User::$information` on a person, sent to `organizationUsers->create()`, `update()` or portal `profile->update()` | removed; `422` when sent with a value. Write each document with `userIdentityDocuments->create()` (portal: `profile->createIdentityDocument()`) and read them with the include `identity_documents` |
| Contract party or contract template party `information` for a person | `identity_documents`: a document's `{id}`, a whole document, or the stored copy sent back unchanged; `information` stays for a company party only |
| Invoice inline `organization_receiver_user` / `organization_sender_user` `information` | `national_identifier` |
| `frontend->informationSchema()` `data.person_information` | `data.identity_documents` |
| `frontend->all()` and `countries()` `user_information` | `identity_documents`, one item a kind |
| Day fields inside the map (`nid_issued_at`, `passport_issued_at`, `passport_expires_at`) | `issued_on` and `expiration_date` on the document |
| A contract's generation blockers `nid_issued_at`, `passport_issued_at` | `issued_on`; `identity_document` and `expiration_date` are new |

## Data exports

| Before | After |
|---|---|
| `$client->exportData`, `Organization\ExportData`, `Enums\ExportData\Types`, `Enums\ExportDataStatuses` | `$client->dataExports`, `Organization\DataExport`, `Enums\DataExport\Types`, `Enums\DataExport\Statuses` |
| `exportData->download()` answered the file's contents | `dataExports->download()` answers an object with `url` and `expires_at`; fetch the file from `url` within the hour |

## Branding

Branding lives on the organization and its projects. Give the inbox or the invoice series a project, and brand
the project.

| Before | After |
|---|---|
| `HelpdeskInbox::$branding_name`, `$branding_logo_organization_file_id`, `$branding_icon_organization_file_id`; `helpdeskInboxes` includes `branding_logo_file`, `branding_icon_file` | removed; set the inbox's `organization_project_id` and read the same three fields and two includes on `projects` |
| The same three fields and two includes on `HelpdeskSettings` and `helpdeskSettings` | removed; a chat is branded by its inbox's project, and by the organization where the inbox has none |
| `InvoicePrefix::$custom_logo_file_id`; `invoicePrefixes` include `custom_logo` | `$organization_project_id`; include `organization_project`, whose `branding_logo_file` is the logo its invoices carry |

## Renamed and removed

| Before | After |
|---|---|
| `invoices`, portal `invoices` and `tenantBillingInvoices` include `last_peppol_exchange` | removed, as the API retires it; on `invoices`, include `network_exchange`, which answers the latest upload, earlier uploads, the deadline and any objection |
| `Employment\Types::DAY_LABOURER` (`day_labourer`) | `Employment\Types::DAY_LABORER` (`day_laborer`) |
| `WorkingTime\AbsenceReasons::CARERS_LEAVE` (`carers_leave`) | `WorkingTime\AbsenceReasons::CAREGIVER_LEAVE` (`caregiver_leave`) |
| `TenantBilling\MeteredDomains::RECEIPT` | removed; receipts are free and never metered |
| `tenantBillingInvoices` includes `bank_account`, `invoice_prefix`, `sender_user`, `deleted_by_user`, `tag_ids`, `contract`, `organization_tasks` | removed |

## Settings that moved

| Before | After |
|---|---|
| Settings `stop_weekly_summary_email`, `stop_task_assignment_email`, `stop_task_completed_email`, `stop_task_digest_email` through `userOrganizationSettings` | `organizationUsers->updateEmailNotifications()` with `weekly_recap`, `task_assigned`, `task_completed`, `tasks_due_digest`; `true` means the email is sent, where the old setting stopped it |

## Answers that changed

- `User::$is_business_entity` follows `User::$kind`, no longer the contact's role. Left out, `kind` is suggested by
  the role.
- `billingSchedules` portal `pause()`, `resume()` and `cancel()` answer `409`
  `billing_schedule_managed_by_provider` while a payment provider charges the schedule. They used to
  succeed while the provider went on charging.
- `billingSchedules->update()` refuses a changed `management_type`; use `billingSchedules->migrate()`.
- `userOrganizationSettings` and `settings->retrieveForUser()` answer `403` `route_denied`
  (`denied_by` `membership`) to anyone who does not work in the organization.
- A charge that did not go through may answer `meta.charge_result.error_code` `approval_required`,
  `part_paid` or `billing_schedule_managed_by_provider`.
- An include the caller may not view is left out of the answer instead of refused: read it with `??`.
- Every write on `taxFilingPeriods` and `taxFilingPeriodPayments` needs the Accounting pack: `402`
  `tenant_feature_required` without it. Reading stays free.
- These may be null: a proposal's `portal_url` and `access_token`, a signature's `sign_session_token` and a
  portal session's `token`, which the API answers only to a caller who may act with them; and an e-invoice
  exchange's `organization_invoice_id`, until the e-invoice is tied to a bill.
- A signature's `sign_session_confirmations_at` names the text message `phone`, where it said `sms`.
- `proposals->fromBillingPackage()` answers `422` when a currency has no exchange rate that day.
- `BillingSchedule\Statuses`, `Invoice\Types` and other enums gained values: give a `match` over one a
  `default`.

## Coming from an older version

Upgrade one version at a time. Each guide is kept at the release it was written for.

| To reach | Read |
|---|---|
| 4.2.0, 4.1.0, 4.0.0 | [the guide at 4.2.0](https://github.com/enlivy/enlivy-php/blob/4.2.0/UPGRADING.md) |
| 3.5.0, 3.4.0, 3.3.0 | [the guide at 3.5.0](https://github.com/enlivy/enlivy-php/blob/3.5.0/UPGRADING.md) |
| 3.2.0 and earlier | [the guide at 3.2.0](https://github.com/enlivy/enlivy-php/blob/3.2.0/UPGRADING.md) |
