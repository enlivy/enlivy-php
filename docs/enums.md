# Enums

The SDK ships string-backed PHP enums under `Enlivy\Enums\` that mirror the
fixed value sets the API accepts and returns. Use them for type-safe request
building and response validation instead of hard-coded strings.

> Human-readable labels, colors and translations are **not** part of these
> enums: they are locale-dependent and change at runtime. Fetch them from the
> frontend bootstrap endpoint via `$client->frontend`.

## Usage

```php
<?php

use Enlivy\Enums\Invoice\Statuses;
use Enlivy\Enums\Payment\PaymentProvider;

// Build requests with typed values
$client->invoices->update('org_inv_xxx', [
    'status' => Statuses::PAID->value,
]);

// Validate untrusted input
$incoming = $_GET['status'] ?? 'paid';

if (! Statuses::isValid($incoming)) {
    throw new \InvalidArgumentException("Unknown invoice status: {$incoming}");
}

// Resolve a response value back to a case: null for one this release does not know
$status = Statuses::tryFrom($client->invoices->retrieve('org_inv_xxx')->status);

// Enumerate
PaymentProvider::values();   // ['stripe', 'paypal']
PaymentProvider::names();    // ['STRIPE', 'PAYPAL']
PaymentProvider::cases();    // native PHP enum cases
```

## Helpers

Every enum uses the `Enlivy\Enums\Concern\EnumValues` trait, on top of native
PHP enum methods:

| Method | Returns |
|--------|---------|
| `values()` | `list<string>` of backing values |
| `names()` | `list<string>` of case names |
| `isValid(string $v)` | `bool`: is `$v` a valid backing value |
| `from()` / `tryFrom()` / `cases()` | native PHP enum behavior |

## Organization

Enums are grouped by domain, e.g. `Enlivy\Enums\Invoice\Statuses`,
`Enlivy\Enums\Payment\PaymentProvider`,
`Enlivy\Enums\TenantBilling\BillingCycles`. Browse `src/Enums/` for the full
set. A selection relevant to recently added features:

| Enum | Values |
|------|--------|
| `EventDelivery\DestinationType` | `webhook`, `slack`, and `app` (read only, an installed App's destination) |
| `EventDelivery\DeliveryStatus` | `pending`, `success`, `failed`, `dropped`, `anomaly` |
| `EventDelivery\TriggerEvent` | dotted event names (`invoice.paid`, `contract.all_parties_signed`, …) |
| `Apps\Distributions` | `public`, `personal` |
| `Apps\InstallationStatuses` | `active`, `suspended`, `removed` |
| `Apps\ConnectionStatuses` | `connected`, `disconnected`, `revoked` |
| `Apps\CapabilityHolders` | `everyone`, `admins`, `roles` |
| `Apps\InstallRequestStatuses` | `pending`, `approved`, `declined`, `cancelled` |
| `Apps\RegistrationRequestStatuses` | `pending`, `approved`, `claimed`, `cancelled`, `expired` |
| `Apps\WidgetStatuses` | `ready`, `disconnected`, `suspended`, `unavailable` |
| `Apps\LifecycleEvents` | `app.installed`, `app.upgraded`, `app.permissions_changed`, `app.suspended`, `app.resumed`, `app.removed`, `app.switched_off`, `app.switched_on`, `connection.revoked` |
| `Apps\ProviderAccessRefusals` | `connection_disconnected`, `connection_revoked`, `installation_suspended`, `installation_removed`, `app_unavailable`, `permission_missing`, `forbidden` |
| `PageLayout\Pages` | `dashboard`, `user_view`, `helpdesk_overview`, `prospect_overview`, `helpdesk_conversation_view`, `report_view`, `invoice_view`, `billing_schedule_view`, `app_overview` |
| `Report\Roles` | `author`, `recipient` |
| `Analytics\SettlementStatuses` | `pending`, `paid`, `overdue`, `scheduled` (the frontend payload's `analytics.settlement_statuses`; `Analytics\StandardStatuses` is the same set and deprecated) |
| `EventTrail\EventType` | event-trail subject change types |
| `EventTrail\Origin` | `back_office`, `client_portal`, `cron`, `webhook`, `system` |
| `Organization\ButtonStyles` | `primary`, `secondary`, `outline` |
| `Prospect\StageTypes` | pipeline stage kinds |
| `Prospect\DuplicateConfidence` | `high`, `medium`, `low` |
| `Prospect\DuplicateSignals` | `linked_organization_user`, `email`, `phone_number`, `name` |
| `Prospect\MergeBlockers` | `conflicting_linked_user`, `different_project`, `conflicting_outcome` |
| `CheckoutSession\Statuses` | `open`, `complete`, `expired` |
| `CheckoutSession\PaymentStatuses` | `unpaid`, `paid`, `no_payment_required` |
| `CheckoutSession\Modes` | `payment`, `setup` |
| `Task\TaskStatuses` | `not_started`, `in_progress`, `waiting`, `completed`, `cancelled` |
| `Task\TaskCancelReasons` | `no_longer_needed`, `duplicate`, `parent_cancelled` |
| `Task\TaskOrigins` | `manual`, `automation`, `import`, `request` |
| `Task\TaskParticipantRoles` | `assignee`, `follower` |
| `Task\TaskParticipantSources` | `creator`, `assigner`, `assigned`, `mentioned`, `commented`, `manual` |
| `WebLinkKinds` | `website`, `directory`, and named networks (`linkedin`, `github`, `trustpilot`, …) |
| `NetworkExchange\RecordingSuggestionBases` | why an inbound bill's recording was suggested (`payment_history`, `identifier_match`, …) |
| `TenantBilling\TrialChangeSetTypes` | `add`, `drop` |
| `Helpdesk\ConversationStates` | `open`, `pending`, `snoozed`, `resolved`, `closed`, `spam` |
| `Helpdesk\ConversationSources` | `widget`, `email`, `portal`, `api` |
| `Helpdesk\ConversationPriorities` | `none`, `low`, `medium`, `high`, `urgent` |
| `Helpdesk\MessageTypes` | `incoming`, `outgoing`, `note`, `activity` |
| `Helpdesk\MessageContentTypes` | `text`, `html`, and the system notices the desk writes itself |
| `Helpdesk\ParticipantSources` | `embed`, `customer`, `author`, `email`, `teammate` |
| `Helpdesk\AssignmentModes` | `manual`, `default_teammate`, `round_robin` |
| `Helpdesk\EmailCollectModes` | `never`, `outside_hours`, `always` |
| `Helpdesk\EmailStyles` | `branded`, `plain` |
| `Helpdesk\ExpectedReplyTimes` | `minutes`, `hours`, `day` |
| `Helpdesk\InboundEmailInterpretations` | what the desk decided a message was (`matched`, `new_conversation`, `quarantined`, `bulk`, `spam`, …) |
| `Helpdesk\InboundEmailCategories` | `unclassified`, `held`, `tickets`, `marketing`, `automated`, `spam`, `failed` |
| `Helpdesk\InboundEmailRuleActions` | `route`, `discard`, `trust` |
| `Helpdesk\ProactiveMessageConditionTypes` | `page_visited`, `time_on_page`, `pages_visited_all`, `pages_visited_any`, `total_page_views` |
| `Helpdesk\ProactiveMessageMatchModes` | `exact`, `contains`, `starts_with`, `regex` |
| `Helpdesk\VisitorEventTypes` | `arrival` and the proactive-message outcomes |
| `Helpdesk\ConversationWaitingOnParties` | `team`, `customer` |
| `Helpdesk\ReplyDues` | `due_soon`, `overdue` |
| `Helpdesk\ReplyTargetClocks` | `calendar`, `working_hours` |
| `Helpdesk\SettingSources` | `inbox`, `organization`, `platform` |
| `Helpdesk\ConversationWaitEndReasons` | `answered`, `handed_to_customer`, `resolved`, `closed`, `merged`, `spam`, `deleted` |
| `Helpdesk\TeamMemberRoles` | `member`, `lead` |
| `BankAccount\StatementFormats` | `pdf`, `mt940`, `camt_053`, `csv`, `spreadsheet`, `other` |
| `Organization\ConnectionLiveness` | `live`, `historical`, `trashed` |
| `Project\ProspectAccessScopes` | `none`, `own`, `own_and_unassigned`, `all` |
| `Access\GranteeTypes` | `user_role`, `project_role`, `project_member`, `person` |
| `Access\ResourceTypes` | `report_schema`, `playbook`, `guideline`, `prospect_pipeline` |
| `Report\Statuses` | `draft`, `submitted`, `acknowledged` |
| `Report\NotificationLogTypes` | `email` |
| `ReportSchema\Kinds` | `daily_log`, `work_report`, `meeting_notes`, `acceptance`, `feedback`, `general` |
| `ReportSchema\Requirements` | `none`, `optional`, `required` |
| `TenantBilling\BillingEffects` | `prorated_now`, `trial`, `next_cycle`, `none` |
| `BillingPackage\BillingEffect` | `now`, `next_cycle` |
| `BillingPackage\SubscriptionTermStatuses` | `active`, `archived` |
| `BillingPackage\ProrationPolicy` | `none`, `prorate_immediately`, `prorate_next_invoice` |
| `BillingSchedule\PhaseFrequency` | `weekly`, `biweekly`, `monthly`, `every_3_months`, `every_6_months`, `yearly` |
| `BillingSchedule\Statuses` | `pending`, `active`, `payment_method_required`, `payment_failed`, `paused`, `awaiting_payment`, `completed`, `cancelled` |
| `BillingSchedule\MigrationBlockers` | what keeps a schedule from moving to Enlivy, see [Moving a Schedule to Enlivy](organization/billing-schedules.md#moving-a-schedule-to-enlivy) |
| `BillingSchedule\InvoiceIssueTrigger` | `on_generation`, `on_payment` |
| `Payment\RefundStatus` | `succeeded`, `failed`, `pending` |
| `Payment\AttentionIssue` | the `issue` in a `needs_attention` event-trail entry's metadata: `double_payment`, `amount_mismatch`, `checkout_not_settled`, `proforma_part_paid`, `payment_on_cancelled_proforma`, `subscription_active_after_migration`, `charged_by_provider_after_migration`, `migration_not_finished`, `provider_unavailable_after_migration`, `billing_cycles_skipped`, `billing_stopped_payment_method_required`, `billing_stopped_payment_failed`, `billing_stopped_pack_inactive`, `billing_stopped_no_invoice_prefix` |
| `BillingPackage\ContractSectionContentSources` | `standard`, `reusable_content`, `purchase_items`, `purchase_terms`, `purchase_summary`, `product_list`, `purchased_product_list` |
| `CurrencyExchangeRateProviders` | `ecb`, `bnr`, `nbp`, `cnb`, `mnb`, `riksbank`, `dn` |
| `DataExport\Types` | `full`, `accounting_saga`, `working_time_timesheet`, `payroll_handoff`, `app_access` |
| `DataExport\Statuses` | `pending`, `cooldown`, `progressing`, `completed`, `error` |
| `DataExport\Steps` | a full export's `progress.step`: `waiting`, `reading`, `zipping`, `completed`, `stopped` |
| `NetworkExchange\DocumentTypeCodes` | `380` (commercial invoice), `381` (credit note), `751` (invoice for a receipt) |
| `Invoice\NotificationLogTypes` | `network_exchange_auto_push`, `email`, `email_auto_send`, `email_reminder_upcoming`, `email_reminder_overdue`, `sms_reminder_upcoming`, `sms_reminder_overdue` |
| `Organization\SettingGroups` | `invoicing`, `invoice_payment_reminder`, `taxes`, `receipts`, `banking`, `contracts`, `sales`, `users`, `blocked_identifiers`, `email`, `stripe_connect`, `network_exchange`, `network_exchange_auto_push`, `ai`, `personalization` |
| `Organization\Environments` | `live`, `sandbox` |
| `Import\StopReasons` | `usage_limit`, `ai_limit`, `consecutive_failures`, `file_unreadable` |
| `BlockedIdentifier\Types` | `email`, `email_domain`, `phone_number` |
| `BlockedIdentifier\Sources` | `organization`, `platform`, `all` |
| `BankTransaction\States` | `backlog`, `completed`, `unbalanced`, `trashed` |
| `Receipt\Directions` | `inbound`, `outbound` |
| `Receipt\Sources` | `uploaded`, `generated` |
| `BillingPackage\PortalDiscoveryMode` | `disabled`, `request`, `checkout` |
| `BillingPackage\OutcomeMode` | `sale`, `funding`, `agreement` |
| `BillingPackage\TierPriceType` | `fixed`, `percent_of_baseline` |
| `BillingPackage\ContractPartySelections` | `standard`, `custom` |
| `BillingPackage\ContractPartySources` | `sender`, `receiver`, `assigned`, `stated` |
| `BillingPackage\ExchangeRateGuarantees` | `invoice`, `acceptance` |
| `Contract\PartyIdentityRequirements` | `contact`, `identity_document`, `civil_registry` |
| `User\IdentityDocumentKinds` | `national_identifier`, `identity_card`, `passport` |
| `User\Kinds` | what a contact is: `individual`, `organization`, `agent` |
| `User\EmailNotifications` | the emails a person may turn off: `weekly_recap`, `task_assigned`, `task_completed`, `tasks_due_digest`, `proposal_viewed`, `proposal_accepted`, `proposal_rejected`, `proposal_expired`, `proposal_contract_generated` |
| `Proposal\Stages` | `drafting`, `awaiting_acceptance`, `awaiting_contract`, `awaiting_signature`, `awaiting_payment`, `closed`, `rejected`, `expired` |
| `Proposal\StageActors` | `organization`, `customer`, `third_party`, `several` |
| `Proposal\NotificationLogTypes` | `email`, `email_seller_viewed`, `email_seller_accepted`, `email_seller_rejected`, `email_seller_expired`, `email_seller_contract_generated` |
| `BillingSchedule\EmailNotifications` | `payment_upcoming`, `invoice`, `invoice_payment_reminder`, `billing_schedule_started`, `billing_schedule_payment_failed`, `billing_schedule_cancelled`, `invoice_payment_received` |
| `BillingSchedule\RenewalPolicy` | `on_cycle_date`, `from_payment_date` |
| `BillingSchedule\StatusGroups` | `ongoing`, `payment_issue`, `ended` |
| `Invoice\StatusGroups` | `issued`, `unpaid`, `settled` |
| `NetworkExchange\Kinds` | `document`, `response` |
| `NetworkExchange\Networks` | `anaf` |
| `NetworkExchange\Resolutions` | `corrected`, `resolved` |
| `NetworkExchange\ResponseReasons` | `not_recognized`, `references`, `legal_details`, `prices`, `quantity`, `items`, `delivery`, `payment_terms`, `other` |
| `NetworkExchange\Responses` | `objected` |
| `Organization\NotificationEventTypes` | `weekly_recap`, `network_exchange_sync`, `peppol_institution_access_blocked`, `network_exchange_objected`, `custom_portal_authentication`, `client_portal_sign_in`, … (48) |
| `Proposal\StatusGroups` | `open`, `won`, `lost` |
| `Receipt\Types` | `standard`, `payment_confirmation` |
| `TenantBilling\PackCoverageLevels` | `supported`, `partial`, `planned`, `unsupported` |

> `Task\TaskStatuses` is both a task's `status` and a task stage's `stage_type`: a
> task takes the type of the stage it sits on. The first three are open. Only
> `no_longer_needed` and `duplicate` may be sent to `tasks->cancel()`;
> `parent_cancelled` is written when a parent's cancellation carries a subtask with
> it.

> `Helpdesk\InboundEmailCategories` groups the interpretations into what a person
> needs to know: whether mail was held, became a ticket, or why it is not work.
> A category is read off the interpretation, so the two never disagree: filter on
> `category` for the coarse view or `interpretation` for a single verdict
> (`unclassified` is mail with no interpretation).

> `BlockedIdentifier\Sources::ALL` is a filter directive on the list endpoint,
> not a value a stored row carries: a row is always `organization` or `platform`.

> `Import\StopReasons` describes why a [data import](organization/data-imports.md)
> stopped short of the end of its file. Only `file_unreadable` cannot be resumed;
> read `summary_json.is_resumable` rather than testing the reason yourself.

> Kept so older rows still read: `TenantBilling\FeaturePacks::TASKS` and the retired report packs, none of
> which can be bought, and `TenantBilling\MeteredDomains::REPORT_SUBMISSION`.

> A `BillingSchedule` the customer asked to end stays `active` until `cancel_effective_at`; `payment_failed`
> is one whose card keeps refusing.

> A bank transaction is `completed` once it is settled in full against the documents it is connected to, and
> `unbalanced` while it is not.

> `Proposal\Stages` is where a proposal sits across itself, its contracts and
> their parties: `status` only records what the row was last set to, so two
> accepted proposals can report different stages. `closed`, `rejected` and
> `expired` are terminal. `Proposal\StageActors` names whose move it is;
> `several` covers both a step either side may take and one that more than one
> side owes.

> `BillingPackage\ExchangeRateGuarantees` picks when the rate for a proposal
> billed in a second currency is fixed: `invoice` re-quotes at issue time,
> `acceptance` freezes the figures the customer accepted.

> `Contract\PartyIdentityRequirements` is cumulative: `contact` needs somewhere
> to write to, `identity_document` adds the party's identity document, and
> `civil_registry` adds the civil-registry data a company registry asks for.
> Which fields each tier means is per-country. A company party carries no birth
> data, so `civil_registry` asks the same of it as `identity_document` does.

> `Proposal\NotificationLogTypes` distinguishes the proposal sent to a customer
> (`email`) from the lifecycle notices reported back to the organization (the
> `email_seller_*` cases). Rows carry `is_seller_notification` so you do not have
> to test the prefix yourself.

> `BillingPackage\OutcomeMode` decides whether a proposal built from the package
> ever produces a fiscal document: only `sale` does. `funding` (share subscriptions,
> loans, grants) and `agreement` (NDAs, framework agreements) settle without an
> invoice, so the charge pipeline never issues one.

## Tax

The tax-compliance subsystem ships a family of enums under `Enlivy\Enums\Tax\`:

| Enum | Values |
|------|--------|
| `Tax\TaxFamilies` | `vat`, `sales_tax`, `income_tax`, `payroll` |
| `Tax\ProductTaxCategories` | `general_services`, `digital_services`, `general_physical_goods`, `foodstuffs`, `printed_books_periodicals`, … (17 EU/UK/CH categories) |
| `Tax\RegistrationSchemes` | `vat_registered`, `small_business_domestic`, `small_business_cross_border`, `oss_union`, `oss_non_union`, `ioss`, `not_registered`, `micro_enterprise`, `profit_tax`, `self_employed_income`, `employer` |
| `Tax\SellerVatStatuses` | `undeclared`, `registered`, `small_business_exempt`, `not_registered`, `not_applicable` |
| `Tax\TaxApplicabilityReasons` | `seller_not_registered`, `outside_scope`, `domestic`, `eu_reverse_charge`, `eu_business_without_vat_id`, `eu_consumer` |
| `Tax\ValidationSources` | `vies`, `anaf`, `manual`, `companies_api` |
| `Tax\RegistrationSuggestionConfidences` | `verified`, `stored_identifier`, `derived`, `country_default` |
| `Tax\RegistrationSuggestionSources` | `companies_api`, `organization_information`, `country_pack`, `activity` |
| `Tax\FilingFrequencies` | `monthly`, `quarterly`, `semiannual`, `annual`, `event_driven` |
| `Tax\FilingPeriodStatuses` | `open`, `closed`, `filed`, `submitted` |
| `Tax\FilingPeriodPaymentTypes` | `payment`, `refund`, `advance`, `penalty`, `interest` |
| `Tax\FilingPeriodPaymentStatuses` | `pending`, `cleared`, `failed` |
| `Tax\AssuranceModes` | `tracked`, `full_books`, `hybrid`, `declared`, `none` |
| `Tax\TaxEventDirections` | `output`, `input` |
| `Tax\TaxEventSourceTypes` | `invoice`, `receipt`, `customs`, `bank_correction`, `authority`, `manual`, `baseline`, `cash_register_z_report` |
| `Tax\TaxEventRegimes` | `accrual`, `cash` |
| `Tax\TaxEventSupplyTypes` | `goods`, `services`, `triangular` |
| `Tax\MappingSuggestionOutcomes` | `candidates`, `no_tax`, `unmatched` |
| `Tax\MappingSuggestionBases` | `supplier_history`, `organization_frequency`, `category_match`, `rate_match`, `forward_resolution`, `foreign_jurisdiction` |
| `Tax\ConfirmationStates` | `confirmed`, `voided`, `unconfirmed` |
| `Tax\ContradictionSources` | `accounts_moved`, `overdue_items`, `meal_vouchers`, `nonresident_services`, `employees_at_year_end`, `activity_code` |
| `Tax\ReturnCorrectionRoutes` | `later_return`, `restatement`, `replacement` |
| `Tax\ReturnDocumentDifferences` | `only_in_return`, `only_in_records`, `without_treatment`, `another_period`, `another_amount`, `another_line` |
| `Tax\ReturnFileFilingStatuses` | `filed`, `accepted`, `rejected`, `retraction` |
| `Tax\ReturnFileHandovers` | `file`, `rendered_pdf` |
| `Tax\ReturnFileSources` | `written`, `uploaded` |
| `Tax\ReturnInconsistencies` | `missing_numbers`, `repeated_document`, `unpublished_exchange_rate`, `conflicting_country`, `conflicting_supply_type` |
| `Tax\ReturnLineSources` | `tax_events`, `computed`, `stated`, `correction`, `documents` |
| `Tax\ReturnNotReconciledReasons` | `no_file`, `file_not_read`, `another_length`, `counterpart_missing`, `not_computed`, `too_many_documents`, `books_not_readable` |
| `Tax\ReturnPreviewMissingKinds` | `issued_without_tax_event`, `tax_events_pending`, `not_issued`, `not_issued_undated`, `arrived_after_filing`, `not_converted` |
| `Tax\ReturnPreviewStates` | `ready`, `incomplete`, `unconfirmed`, `refused` |
| `Tax\ReturnReconciliationCounterparts` | `computed`, `documents`, `another_return` |
| `Tax\ReturnReconciliationStates` | `agrees`, `differs`, `not_compared` |
| `Tax\ReturnSettlementDirections` | `to_pay`, `to_recover`, `nothing` |
| `Tax\TaxCoverageCapabilities` | `track_deadlines`, `compute_figures`, `preview_return`, `write_file`, `official_check`, `reconcile_return`, `correct_return` |
| `Tax\TaxObligationApplicabilityReasons` | `scheme_held`, `scheme_not_held`, `organization_type_obliged`, `organization_type_not_obliged`, `organization_type_not_stated`, `every_organization` |
| `Tax\TaxReturnCorrectionSources` | `detected`, `stated` |
| `Tax\TaxReturnCorrectionStatuses` | `proposed`, `approved`, `dismissed`, `declared` |
| `Tax\ThresholdCrossingEffects` | `crossing_transaction`, `day_after_crossing`, `next_month`, `next_year`, `crossing_excess`, `crossing_quarter` |
| `Tax\ThresholdStandings` | `under`, `in_tolerance`, `crossed` |
| `Tax\TurnoverCountingDays` | `supplied`, `collected` |
| `Tax\TurnoverMeasures` | `net`, `gross` |
| `Tax\TurnoverNotCheckedFacts` | `place_of_supply`, `fixed_assets`, `exempt_supplies`, `linked_enterprises`, `partial_payments`, `unrefunded_credit_notes`, `supply_kind`, `prior_year`, `sources_conflict` |
| `Tax\UnstatedKinds` | `empty`, `prefilled`, `assumed`, `absent_case` |
| `Tax\UnstatedModes` | `confirm`, `warn` |
| `Tax\DocumentTaxSources` | `determined`, `stated` |
| `Tax\EuConsumerRegimes` | `origin`, `threshold_exceeded`, `destination` |
| `Tax\PlacesOfSupply` | `seller_country`, `customer_country`, `outside_eu` |
| `Tax\TaxEventRevenueTypes` | `interest`, `other_operating_income`, `other_financial_income`, `fixed_asset_sale`, `discounts_received`, `subsidy`, `insurance_compensation`, `provision_reversal`, `exchange_difference`, `dividends`, `foreign_income_taxed` |
| `Tax\TaxRateApplicabilityConditions` | `without_oss_registration` |
| `Tax\TaxTreatmentGaps` | `counterparty_country_unknown`, `registered_supplier_without_tax`, `tax_without_rows`, `supplier_without_vat_number`, `mixed_document`, `domestic_sale_without_tax`, `consumer_sale_without_tax`, `catalog_gap` |
| `Tax\TaxTreatmentReasons` | `seller_not_registered`, `domestic_taxed`, `domestic_supplier_not_registered`, `domestic_exempt`, `eu_acquisition_services`, `eu_acquisition_goods`, … (14) |

## Accounting, assets & engagement

| Enum | Values |
|------|--------|
| `Accounting\AccountControls` | `customers`, `suppliers`, `vat`, `bank` |
| `Accounting\AccountKinds` | `asset`, `liability`, `equity`, `income`, `expense`, `asset_or_liability`, `off_balance` |
| `Accounting\AssetBookKinds` | `fixed_asset`, `low_value_item`, `goods_for_resale` |
| `Accounting\AssetCostKinds` | `disposal`, `return`, `price_change` |
| `Accounting\BookDocumentEditionRules` | `period_covered`, `period_start`, `fiscal_year_start`, `day_of_application`, `not_stated`, `no_model` |
| `Accounting\BookDocumentGroups` | `journals`, `ledgers`, `partners`, `inventory`, `statements` |
| `Accounting\BookDocumentKinds` | `journal`, `general_ledger`, `account_statement`, `trial_balance`, `partner_balances`, `partner_statement`, … (15) |
| `Accounting\BookFileDeletionReasons` | `file_missing`, `file_damaged`, `wrong_copy`, `other` |
| `Accounting\BookFileFormats` | `pdf`, `csv` |
| `Accounting\BookFileOrigins` | `rendered`, `uploaded` |
| `Accounting\BookFileReplacementReasons` | `made_again`, `signed_copy_uploaded` |
| `Accounting\BookFileRetentions` | `temporary`, `kept` |
| `Accounting\BookFileSignatureAssurances` | `stated`, `read_not_validated` |
| `Accounting\BookFileSignatureKinds` | `handwritten_scan`, `electronic` |
| `Accounting\BookkeepingMethods` | `double_entry`, `single_entry` |
| `Accounting\BooksLockReasons` | `entry_posted`, `entry_written_by_a_person`, `period_closed`, `tax_filing_period_not_open`, `settled_in_books` |
| `Accounting\BooksStates` | `none`, `proposed`, `posted`, `closed` |
| `Accounting\BooksWaysForward` | `unpost_entry`, `delete_entry`, `issue_credit_note`, `issue_reversal_invoice`, `issue_reversal_receipt`, `write_correcting_entry`, `reopen_tax_filing_period`, `unpost_payment_entry` |
| `Accounting\ClosingKinds` | `retained_earnings`, `depreciation`, `spread_release`, `low_value_items`, `vat`, `vat_credit_applied`, `vat_rounding`, `revaluation`, `profit_tax`, `revenue_tax`, `profit_or_loss` |
| `Accounting\ClosingOutcomes` | `proposed`, `nothing_to_close`, `not_due`, `skipped` |
| `Accounting\DocumentKinds` | `invoice`, `credit_note`, `receipt`, `bank_transaction`, `cash_transaction`, `payslip`, `accounting_note`, `asset_movement`, `cash_register_z_report`, `other` |
| `Accounting\EntryOrigins` | `manual`, `rule`, `run` |
| `Accounting\EntrySides` | `debit`, `credit` |
| `Accounting\EntrySkipReasons` | `no_exchange_rate`, `settled_amount_unknown`, `settled_document_without_entry`, `no_account`, `unbalanced`, `cash_accounting_not_covered`, … (22) |
| `Accounting\EntryStatuses` | `proposed`, `posted` |
| `Accounting\FinancialStatementSizeClasses` | `micro`, `small`, `medium_or_large` |
| `Accounting\JournalKinds` | `sales`, `purchases`, `bank`, `cash`, `payroll`, `general`, `opening`, `closing` |
| `Accounting\LedgerRefusalReasons` | `unbalanced`, `article_unbalanced`, `article_number_gap`, `off_balance_mixed`, `too_few_lines`, `document_missing`, … (89) |
| `Accounting\LedgerRuns` | `propose_entries`, `propose_closing_entries`, `post_entries`, `follow_document_change`, `propose_profit_tax_adjustments`, `sync_chart`, `import_opening_balances` |
| `Accounting\OpeningImportFormats` | `csv`, `spreadsheet` |
| `Accounting\OpeningImportRowStates` | `matched`, `folded`, `total_row`, `not_an_account`, `zero_balance`, `skipped`, … (14) |
| `Accounting\OpeningImportStatementKinds` | `open_items`, `assets`, `goods`, `vat_credit`, `tax_loss` |
| `Accounting\PeriodNextSteps` | `fix_skipped`, `post_entries`, `prepare_again`, `issue_goods`, `confirm_returns`, `close`, `nothing` |
| `Accounting\PeriodStatuses` | `open`, `closed` |
| `Accounting\PostingRoles` | `receivables`, `payables`, `vat_collected`, `vat_deductible`, `vat_not_yet_chargeable`, `vat_payable`, … (49) |
| `Accounting\PostingRuleSubjects` | `bank_account`, `bank_transaction_cost_type`, `user` |
| `Accounting\PreviousStatementsSources` | `written`, `uploaded`, `not_needed` |
| `Accounting\ProfitTaxAdjustmentEffects` | `adds`, `deducts`, `reduces_tax` |
| `Accounting\ProfitTaxAdjustmentSources` | `determined`, `stated` |
| `Accounting\ProfitTaxAdjustmentStatuses` | `proposed`, `approved`, `dismissed` |
| `Accounting\ReversalMethods` | `opposite_side`, `negative_amount` |
| `Accounting\ShortageVatReasons` | `no_bill`, `bill_states_no_input_tax`, `bill_states_several_rates` |
| `Accounting\SpreadKinds` | `depreciation`, `prepaid_expense`, `deferred_income` |
| `Accounting\StatementColumnUnits` | `amount`, `count`, `percent` |
| `Accounting\TrialBalanceColumns` | `opening_of_year`, `previous_sums`, `period`, `total_sums`, `closing`, `opening_of_period` |
| `Accounting\TrialBalanceForms` | `four_equalities`, `five_equalities` |
| `Accounting\TrialBalanceLevels` | `synthetic`, `analytic`, `partner` |
| `Asset\AssetAcknowledgmentMethods` | `holder_confirmed`, `signed_document` |
| `Asset\AssetCategories` | `land`, `building`, `building_improvement`, `plant_and_machinery`, `vehicle`, `computer_equipment`, `furniture_and_equipment`, `software`, `intangible_right`, `other`, `supplies`, `goods_for_resale` |
| `Asset\AssetDisposalKinds` | `sold`, `scrapped`, `lost`, `stolen`, `donated`, `consumed`, `returned_to_owner`, `returned_to_supplier` |
| `Asset\AssetInUseReasons` | `place_holds_quantity`, `place_has_child_places`, `type_has_assets`, `asset_has_movements`, `movement_acknowledged`, `movement_is_an_acquisition`, … (17) |
| `Asset\AssetMovementKinds` | `acquisition`, `transfer`, `handover`, `return`, `disposal` |
| `Asset\AssetPositionKinds` | `place`, `holder` |
| `Asset\AssetPurposes` | `own_use`, `rental`, `investment`, `sale` |
| `Engagement\EmailHeldReasons` | `rate_limited`, `pack_missing`, `not_connected` |
| `Engagement\EmailKinds` | `one_off`, `evergreen` |
| `Engagement\EmailStatuses` | `draft`, `scheduled`, `sending`, `sent`, `cancelled`, `live`, `paused` |
| `Engagement\EnrollmentExitReasons` | `opted_out`, `replied`, `stopped_matching`, `no_address`, `pack_missing`, `not_connected`, `not_sent`, `address_suppressed` |
| `Engagement\EnrollmentStatuses` | `active`, `completed`, `exited`, `skipped` |
| `Engagement\ListAudiences` | `organization_users`, `prospects` |
| `Engagement\ListMatches` | `all`, `any` |
| `Engagement\ListRuleConditions` | `is`, `is_not`, `in`, `not_in`, `is_set`, `is_not_set`, `within_last_days` |
| `Engagement\ListRuleFields` | `organization_user_role_id`, `tag_ids`, `address_country_code`, `country_code`, `locale`, `created_at` |
| `Engagement\ListRuleRelations` | `invoices`, `billing_schedules`, `proposals` |
| `Engagement\ListRuleTypes` | `group`, `person`, `has`, `has_none`, `prospect` |
| `Engagement\OptOutSources` | `one_click`, `preferences_page`, `member` |
| `Engagement\SequenceStatuses` | `paused`, `live` |
| `MessageDelivery\DeliveryErrorCategories` | `credential_invalid`, `sender_not_allowed`, `sender_misconfigured`, `sender_unregistered`, `destination_blocked`, `provider_unavailable`, … (13) |
| `MessageDelivery\MessageChannels` | `email`, `sms` |
| `MessageDelivery\MessageDeliveryStatuses` | `pending`, `accepted`, `sent`, `delivered`, `undelivered`, `failed`, `unknown`, `bounced`, `complained`, `suppressed` |
| `MessageDelivery\NotificationLogKinds` | `notification`, `invoice`, `proposal`, `report`, `contract_signature` |
| `MessageDelivery\SuppressionReasons` | `bounced`, `complained`, `opted_out` |
| `Sms\SmsSenderKinds` | `phone_number`, `alphanumeric`, `short_code`, `provider_pool` |

## Employment & working time

The payroll lane ships enums under `Enlivy\Enums\Employment\`,
`Enlivy\Enums\WorkingTime\` and `Enlivy\Enums\Payslip\`:

| Enum | Values |
|------|--------|
| `Employment\Types` | `permanent`, `fixed_term`, `part_time`, `day_laborer`, `copyright`, `contractor`, `internship` |
| `Employment\Lifecycles` | `scheduled`, `active`, `ended`, `undated` |
| `Employment\PayPeriods` | `weekly`, `biweekly`, `semi_monthly`, `four_weekly`, `monthly` |
| `Employment\RegistryStatuses` | `unknown`, `not_required`, `required`, `confirmed` |
| `Employment\AgreementTypes` | `weekly_hours_opt_out`, `working_time_exemption` |
| `Employment\FilingCadences` | `monthly`, `per_payday`, `quarterly`, `annual`, `event_driven` |
| `Employment\FactSources` | `contract`, `official_registry`, `user_asserted`, `migrated_inferred`, `unknown` |
| `Employment\JurisdictionAxes` | `work`, `payroll`, `social_security`, `tax` |
| `WorkingTime\DayDispositions` | `worked`, `absent`, `rest_day`, `public_holiday`, `scheduled_non_working_day`, `unknown` |
| `WorkingTime\DayOrigins` | `derived`, `authored`, `imported`, `corrected` |
| `WorkingTime\AttestationMethods` | `worker_confirmed`, `supervisor_approved`, `period_close`, `signed_document` |
| `WorkingTime\AttestationStatuses` | `unattested`, `attested`, `voided` |
| `WorkingTime\RecordSourceTypes` | `document`, `import_batch`, `device_event`, `external_system` |
| `WorkingTime\RetentionStatuses` | `protected`, `retained`, `expired`, `unresolved` |
| `WorkingTime\BreakTypes` | `meal`, `rest`, `other` |
| `WorkingTime\OvertimeBases` | `daily`, `weekly`, `daily_and_weekly` |
| `WorkingTime\LimitBreaches` | `daily_rest`, `weekly_rest`, `weekly_average`, `weekly_absolute`, `night_average`, `daily_maximum` |
| `WorkingTime\AbsenceReasons` | `annual_leave`, `sick_leave`, `maternity_leave`, … (10 statutory reasons) |
| `WorkingTime\TermUnits` | `hours`, `days` |
| `Payslip\LineTypes` | `informational`, `earning`, `employee_contribution`, `tax_relief`, `tax`, `post_tax_deduction`, `employer_contribution` |
| `Payslip\LineCodes` | 48 codes spanning the seven line types (`base_salary`, `income_tax`, `pension_employer`, …) |
| `Payslip\LineSources` | `entered`, `computed`, `imported` |

> `WorkingTime\AbsenceReasons` is redacted for viewers who may not see it: when
> `absence_reason_redacted` is true on a working-time day, `absence_reason` is
> withheld rather than merely blank.

## Stability

These mirror the API contract and may gain cases as the API evolves. Always
handle unknown values defensively (`tryFrom()` returns `null` rather than
throwing): a newer API may return a case an older SDK build does not know.
