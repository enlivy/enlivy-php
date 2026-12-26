<?php

declare(strict_types=1);

namespace Enlivy\Tests\Unit;

use Enlivy\Enums\Access\GranteeTypes;
use Enlivy\Enums\Access\ResourceTypes as AccessResourceTypes;
use Enlivy\Enums\Analytics\SettlementStatuses;
use Enlivy\Enums\Analytics\StandardStatuses;
use Enlivy\Enums\Apps\CapabilityHolders;
use Enlivy\Enums\Apps\ConnectionStatuses;
use Enlivy\Enums\Apps\Distributions;
use Enlivy\Enums\Apps\InstallationStatuses;
use Enlivy\Enums\Apps\InstallRequestStatuses;
use Enlivy\Enums\Apps\LifecycleEvents;
use Enlivy\Enums\Apps\ProviderAccessRefusals;
use Enlivy\Enums\Apps\RegistrationRequestStatuses;
use Enlivy\Enums\Apps\WidgetStatuses;
use Enlivy\Enums\EventDelivery\DestinationType;
use Enlivy\Enums\DataExport\Types as DataExportTypes;
use Enlivy\Enums\PageLayout\Pages as PageLayoutPages;
use Enlivy\Enums\Report\Roles as ReportRoles;
use Enlivy\Enums\BankTransaction\States as BankTransactionStates;
use Enlivy\Enums\BillingPackage\ContractPartySelections;
use Enlivy\Enums\BillingPackage\ExchangeRateGuarantees;
use Enlivy\Enums\BillingPackage\ContractPartySources;
use Enlivy\Enums\BillingPackage\OutcomeMode;
use Enlivy\Enums\BillingPackage\PortalDiscoveryMode;
use Enlivy\Enums\BillingPackage\TierPriceType;
use Enlivy\Enums\BlockedIdentifier\Sources as BlockedIdentifierSources;
use Enlivy\Enums\BlockedIdentifier\Types as BlockedIdentifierTypes;
use Enlivy\Enums\BillingSchedule\InvoiceIssueTrigger;
use Enlivy\Enums\BillingSchedule\Statuses as BillingScheduleStatuses;
use Enlivy\Enums\CheckoutSession\Modes as CheckoutSessionModes;
use Enlivy\Enums\CheckoutSession\PaymentStatuses as CheckoutSessionPaymentStatuses;
use Enlivy\Enums\CheckoutSession\Statuses as CheckoutSessionStatuses;
use Enlivy\Enums\Concern\EnumValues;
use Enlivy\Enums\Receipt\Directions as ReceiptDirections;
use Enlivy\Enums\Report\Statuses as ReportStatuses;
use Enlivy\Enums\ReportSchema\Kinds as ReportSchemaKinds;
use Enlivy\Enums\ReportSchema\Requirements as ReportSchemaRequirements;
use Enlivy\Enums\Receipt\Sources as ReceiptSources;
use Enlivy\Enums\Import\StopReasons;
use Enlivy\Enums\Invoice\Statuses as InvoiceStatuses;
use Enlivy\Enums\Organization\EntityManifest;
use Enlivy\Enums\Organization\Environments;
use Enlivy\Enums\EventTrail\EventType as EventTrailEventType;
use Enlivy\Enums\Payment\AttentionIssue;
use Enlivy\Enums\Payment\PaymentProvider;
use Enlivy\Enums\Payment\RefundStatus;
use Enlivy\Enums\Contract\PartyIdentityRequirements;
use Enlivy\Enums\User\IdentityDocumentKinds;
use Enlivy\Enums\Helpdesk\ConversationWaitingOnParties;
use Enlivy\Enums\Helpdesk\InboundEmailCategories;
use Enlivy\Enums\Helpdesk\InboundEmailInterpretations;
use Enlivy\Enums\Helpdesk\MessageContentTypes;
use Enlivy\Enums\Helpdesk\ReplyDues;
use Enlivy\Enums\Proposal\NotificationLogTypes as ProposalNotificationLogTypes;
use Enlivy\Enums\Report\NotificationLogTypes as ReportNotificationLogTypes;
use Enlivy\Enums\Proposal\PaymentMethodKind;
use Enlivy\Enums\Proposal\StageActors as ProposalStageActors;
use Enlivy\Enums\Proposal\Stages as ProposalStages;
use Enlivy\Enums\Proposal\Statuses as ProposalStatuses;
use Enlivy\Enums\Tax\TaxApplicabilityReasons;
use Enlivy\Enums\Tax\TaxEventDirections;
use Enlivy\Enums\Task\TaskCancelReasons;
use Enlivy\Enums\Task\TaskParticipantRoles;
use Enlivy\Enums\Task\TaskStatuses;
use Enlivy\Enums\TenantBilling\BillingCycles;
use Enlivy\Enums\TenantBilling\MeteredDomains;
use Enlivy\Enums\Employment\Types as EmploymentTypes;
use Enlivy\Enums\User\EmailNotifications;
use Enlivy\Enums\User\Kinds as UserKinds;
use Enlivy\Enums\WebLinkKinds;
use Enlivy\Enums\WorkingTime\AbsenceReasons;
use PHPUnit\Framework\TestCase;

final class EnumsTest extends TestCase
{
    public function testEnumValuesTraitHelpers(): void
    {
        $this->assertContains('paid', InvoiceStatuses::values());
        $this->assertContains('PAID', InvoiceStatuses::names());
        $this->assertTrue(InvoiceStatuses::isValid('draft'));
        $this->assertFalse(InvoiceStatuses::isValid('not_a_status'));
        $this->assertSame(InvoiceStatuses::OVERDUE, InvoiceStatuses::tryFrom('overdue'));
        $this->assertNull(InvoiceStatuses::tryFrom('not_a_status'));
    }

    public function testCriticalContractValues(): void
    {
        $this->assertSame('paid', InvoiceStatuses::PAID->value);
        $this->assertSame(['stripe', 'paypal'], PaymentProvider::values());
        $this->assertSame(['monthly', 'yearly'], BillingCycles::values());
        $this->assertSame(['bank_transfer', 'card'], PaymentMethodKind::values());
        $this->assertSame(['succeeded', 'failed', 'pending'], RefundStatus::values());
        $this->assertSame(['output', 'input'], TaxEventDirections::values());
        $this->assertSame(
            ['seller_not_registered', 'outside_scope', 'domestic', 'eu_reverse_charge', 'eu_business_without_vat_id', 'eu_consumer'],
            TaxApplicabilityReasons::values(),
        );
        $this->assertSame(['live', 'sandbox'], Environments::values());
        $this->assertSame(['invoice', 'acceptance'], ExchangeRateGuarantees::values());
        $this->assertSame(
            ['contact', 'identity_document', 'civil_registry'],
            PartyIdentityRequirements::values(),
        );
        $this->assertSame(
            ['national_identifier', 'identity_card', 'passport'],
            IdentityDocumentKinds::values(),
        );
        $this->assertSame(
            ['organization', 'customer', 'third_party', 'several'],
            ProposalStageActors::values(),
        );
        $this->assertSame(
            [
                'drafting',
                'awaiting_acceptance',
                'awaiting_contract',
                'awaiting_signature',
                'awaiting_payment',
                'closed',
                'rejected',
                'expired',
            ],
            ProposalStages::values(),
        );
        $this->assertSame(
            [
                'email',
                'email_seller_viewed',
                'email_seller_accepted',
                'email_seller_rejected',
                'email_seller_expired',
                'email_seller_contract_generated',
            ],
            ProposalNotificationLogTypes::values(),
        );
        $this->assertSame(['email'], ReportNotificationLogTypes::values());
        $this->assertSame(
            ['email', 'email_domain', 'phone_number'],
            BlockedIdentifierTypes::values(),
        );
        $this->assertSame(
            ['organization', 'platform', 'all'],
            BlockedIdentifierSources::values(),
        );
        $this->assertSame(['inbound', 'outbound'], ReceiptDirections::values());
        $this->assertSame(['uploaded', 'generated'], ReceiptSources::values());
        $this->assertSame(['disabled', 'request', 'checkout'], PortalDiscoveryMode::values());
        $this->assertSame(
            ['usage_limit', 'ai_limit', 'consecutive_failures', 'file_unreadable'],
            StopReasons::values(),
        );
        $this->assertSame(
            [
                'pending',
                'active',
                'payment_method_required',
                'payment_failed',
                'paused',
                'awaiting_payment',
                'completed',
                'cancelled',
            ],
            BillingScheduleStatuses::values(),
        );
        $this->assertSame(['on_generation', 'on_payment'], InvoiceIssueTrigger::values());
        $this->assertSame(['open', 'complete', 'expired'], CheckoutSessionStatuses::values());
        $this->assertSame(['unpaid', 'paid', 'no_payment_required'], CheckoutSessionPaymentStatuses::values());
        $this->assertSame(['payment', 'setup'], CheckoutSessionModes::values());
        $this->assertSame(['sale', 'funding', 'agreement'], OutcomeMode::values());
        $this->assertSame(['fixed', 'percent_of_baseline'], TierPriceType::values());
        $this->assertSame(['standard', 'custom'], ContractPartySelections::values());
        $this->assertSame(
            ['sender', 'receiver', 'assigned', 'stated'],
            ContractPartySources::values(),
        );
        $this->assertContains('agreed', ProposalStatuses::values());
        $this->assertSame(
            ['backlog', 'completed', 'unbalanced', 'trashed'],
            BankTransactionStates::values(),
        );
        $this->assertSame(
            ['not_started', 'in_progress', 'waiting', 'completed', 'cancelled'],
            TaskStatuses::values(),
        );
        $this->assertSame(['no_longer_needed', 'duplicate', 'parent_cancelled'], TaskCancelReasons::values());
        $this->assertSame(['assignee', 'follower'], TaskParticipantRoles::values());
        $this->assertSame(
            ['unclassified', 'held', 'tickets', 'marketing', 'automated', 'spam', 'failed'],
            InboundEmailCategories::values(),
        );
        $this->assertContains('quarantined', InboundEmailInterpretations::values());
        $this->assertContains('bulk', InboundEmailInterpretations::values());
        $this->assertSame(['team', 'customer'], ConversationWaitingOnParties::values());
        $this->assertSame(['due_soon', 'overdue'], ReplyDues::values());
        $this->assertContains('waiting_on_set', MessageContentTypes::values());
        $this->assertContains('team_assigned', MessageContentTypes::values());
        $this->assertContains('website', WebLinkKinds::values());
        $this->assertContains('directory', WebLinkKinds::values());
        $this->assertContains('needs_attention', EventTrailEventType::values());
        $this->assertContains('migrated', EventTrailEventType::values());
        $this->assertSame(['individual', 'organization', 'agent'], UserKinds::values());
        $this->assertSame(
            [
                'weekly_recap',
                'task_assigned',
                'task_completed',
                'tasks_due_digest',
                'proposal_viewed',
                'proposal_accepted',
                'proposal_rejected',
                'proposal_expired',
                'proposal_contract_generated',
            ],
            EmailNotifications::values(),
        );
        $this->assertSame(
            [
                'double_payment',
                'amount_mismatch',
                'checkout_not_settled',
                'proforma_part_paid',
                'payment_on_cancelled_proforma',
                'subscription_active_after_migration',
                'charged_by_provider_after_migration',
                'migration_not_finished',
                'provider_unavailable_after_migration',
                'billing_cycles_skipped',
                'billing_stopped_payment_method_required',
                'billing_stopped_payment_failed',
                'billing_stopped_pack_inactive',
                'billing_stopped_no_invoice_prefix',
            ],
            AttentionIssue::values(),
        );
        $this->assertSame(['user_role', 'project_role', 'project_member', 'person'], GranteeTypes::values());
        $this->assertSame(['report_schema', 'playbook', 'guideline', 'prospect_pipeline'], AccessResourceTypes::values());
        $this->assertSame(['draft', 'submitted', 'acknowledged'], ReportStatuses::values());
        $this->assertSame(
            ['daily_log', 'work_report', 'meeting_notes', 'acceptance', 'feedback', 'general'],
            ReportSchemaKinds::values(),
        );
        $this->assertSame(['none', 'optional', 'required'], ReportSchemaRequirements::values());
        $this->assertContains('report_schema', MeteredDomains::values());
    }

    /**
     * Project member roles became project roles each organization owns, and report schema types
     * became kinds.
     */
    public function testFixedProjectMemberRolesAndReportSchemaTypesStayRemoved(): void
    {
        $this->assertFalse(enum_exists('Enlivy\\Enums\\Project\\MemberRoles'));
        $this->assertFalse(enum_exists('Enlivy\\Enums\\ReportSchema\\Types'));
    }

    public function testAppEnumsCarryTheirWireValues(): void
    {
        $this->assertSame(['public', 'personal'], Distributions::values());
        $this->assertSame(['everyone', 'admins', 'roles'], CapabilityHolders::values());
        $this->assertSame(['active', 'suspended', 'removed'], InstallationStatuses::values());
        $this->assertSame(['connected', 'disconnected', 'revoked'], ConnectionStatuses::values());
        $this->assertSame(['pending', 'approved', 'declined', 'cancelled'], InstallRequestStatuses::values());
        $this->assertSame(['pending', 'approved', 'claimed', 'cancelled', 'expired'], RegistrationRequestStatuses::values());
        $this->assertSame(['ready', 'disconnected', 'suspended', 'unavailable'], WidgetStatuses::values());
        $this->assertSame(
            ['connection_disconnected', 'connection_revoked', 'installation_suspended', 'installation_removed', 'app_unavailable', 'permission_missing', 'forbidden'],
            ProviderAccessRefusals::values(),
        );
        $this->assertSame(
            ['app.installed', 'app.upgraded', 'app.permissions_changed', 'app.suspended', 'app.resumed', 'app.removed', 'app.switched_off', 'app.switched_on', 'connection.revoked'],
            LifecycleEvents::values(),
        );
        $this->assertSame(
            ['dashboard', 'user_view', 'helpdesk_overview', 'prospect_overview', 'helpdesk_conversation_view', 'report_view', 'invoice_view', 'billing_schedule_view', 'app_overview'],
            PageLayoutPages::values(),
        );
    }

    public function testAppsJoinTheDestinationTypesAndTheExportTypes(): void
    {
        $this->assertSame(['webhook', 'slack', 'app'], DestinationType::values());
        $this->assertContains('app_access', DataExportTypes::values());
    }

    public function testReportRolesAndSettlementStatuses(): void
    {
        $this->assertSame(['author', 'recipient'], ReportRoles::values());
        $this->assertSame(['pending', 'paid', 'overdue', 'scheduled'], SettlementStatuses::values());
        $this->assertSame(StandardStatuses::values(), SettlementStatuses::values());
    }

    /**
     * Task statuses became typed task stages in 3.3.0, and the entity was renamed with them.
     */
    public function testTaskStatusEntityStaysRenamed(): void
    {
        $this->assertContains('task_stage', EntityManifest::values());
        $this->assertNotContains('task_status', EntityManifest::values());
    }

    /**
     * The two cases upstream retired in 2.7.0. Pinned so a well-meaning restore has to
     * argue with a test rather than silently re-introduce a status the API never sends.
     */
    public function testRetiredBillingScheduleStatusesStayRemoved(): void
    {
        $this->assertNotContains('subscription_required', BillingScheduleStatuses::values());
        $this->assertNotContains('cancelling', BillingScheduleStatuses::values());
    }

    /**
     * Values the API renamed or stopped sending in 5.0.0.
     */
    public function testRenamedAndRetiredValuesStayRemoved(): void
    {
        $this->assertContains('day_laborer', EmploymentTypes::values());
        $this->assertNotContains('day_labourer', EmploymentTypes::values());
        $this->assertContains('caregiver_leave', AbsenceReasons::values());
        $this->assertNotContains('carers_leave', AbsenceReasons::values());
        $this->assertNotContains('receipt', MeteredDomains::values());
    }

    /**
     * The four states upstream merged away in 3.0.0. A transaction is now either settled
     * against its documents (completed) or it is not (unbalanced); nothing reports how far
     * along that reconciliation got.
     */
    public function testMergedBankTransactionStatesStayRemoved(): void
    {
        foreach (['classified', 'connected', 'connected_partially', 'danger'] as $retired) {
            $this->assertNotContains($retired, BankTransactionStates::values());
        }
    }

    /**
     * Structural guard: every mirrored enum is a string-backed enum that uses
     * the shared EnumValues trait. Catches drift if the mirror is regenerated.
     */
    public function testEveryEnumIsStringBackedAndUsesTrait(): void
    {
        $base = \dirname(__DIR__, 2) . '/src/Enums';
        $files = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($base, \FilesystemIterator::SKIP_DOTS),
        );

        $count = 0;
        foreach ($files as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }
            $relative = str_replace([$base . '/', '/', '.php'], ['', '\\', ''], $file->getPathname());
            $fqcn = 'Enlivy\\Enums\\' . $relative;

            if ($fqcn === 'Enlivy\\Enums\\Concern\\EnumValues') {
                continue;
            }

            $this->assertTrue(enum_exists($fqcn), "{$fqcn} is not an enum");

            $reflection = new \ReflectionEnum($fqcn);
            $this->assertTrue($reflection->isBacked(), "{$fqcn} is not backed");
            $this->assertSame('string', (string) $reflection->getBackingType(), "{$fqcn} is not string-backed");
            $this->assertContains(
                EnumValues::class,
                $reflection->getTraitNames(),
                "{$fqcn} does not use EnumValues",
            );
            $this->assertNotEmpty($fqcn::cases(), "{$fqcn} has no cases");
            $count++;
        }

        $this->assertGreaterThanOrEqual(321, $count, 'Expected at least 321 mirrored enums');
    }
}
