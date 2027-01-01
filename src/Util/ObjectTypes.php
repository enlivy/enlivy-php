<?php

declare(strict_types=1);

namespace Enlivy\Util;

use Enlivy\AiAgent;
use Enlivy\ApiResource;
use Enlivy\AppRegistrationRequest;
use Enlivy\InvitationCode;
use Enlivy\OAuthToken;
use Enlivy\Organization;
use Enlivy\Organization\AccessGrant;
use Enlivy\Organization\Accountant;
use Enlivy\Organization\AccountingAccount;
use Enlivy\Organization\AccountingAsset;
use Enlivy\Organization\AccountingAssetCost;
use Enlivy\Organization\AccountingBookFile;
use Enlivy\Organization\AccountingEntry;
use Enlivy\Organization\AccountingEntryLine;
use Enlivy\Organization\AccountingFiscalYear;
use Enlivy\Organization\AccountingJournal;
use Enlivy\Organization\AccountingOpeningImport;
use Enlivy\Organization\AccountingPeriod;
use Enlivy\Organization\AccountingPostingRule;
use Enlivy\Organization\AccountingProfitTaxAdjustment;
use Enlivy\Organization\AccountingProfitTaxCarryforward;
use Enlivy\Organization\AccountingSignOff;
use Enlivy\Organization\AccountingSpread;
use Enlivy\Organization\AccountingStatementFact;
use Enlivy\Organization\ApiCredential;
use Enlivy\Organization\AppInstallation;
use Enlivy\Organization\AppInstallRequest;
use Enlivy\Organization\Asset;
use Enlivy\Organization\AssetCount;
use Enlivy\Organization\AssetMovement;
use Enlivy\Organization\AssetPlace;
use Enlivy\Organization\AssetPurpose;
use Enlivy\Organization\AssetType;
use Enlivy\Organization\BankAccount;
use Enlivy\Organization\BankTransaction;
use Enlivy\Organization\BankTransactionCostType;
use Enlivy\Organization\BlockedIdentifier;
use Enlivy\Organization\BillingSchedule;
use Enlivy\Organization\CashRegister;
use Enlivy\Organization\CashRegisterZReport;
use Enlivy\Organization\CheckoutSession;
use Enlivy\Organization\Comment;
use Enlivy\Organization\Contract;
use Enlivy\Organization\Connection;
use Enlivy\Organization\EngagementEmail;
use Enlivy\Organization\EngagementEmailRecipient;
use Enlivy\Organization\EngagementList;
use Enlivy\Organization\EngagementOptOut;
use Enlivy\Organization\EngagementSequence;
use Enlivy\Organization\EngagementSequenceEnrollment;
use Enlivy\Organization\EngagementSequenceStep;
use Enlivy\Organization\HelpdeskConversation;
use Enlivy\Organization\HelpdeskConversationMessage;
use Enlivy\Organization\HelpdeskConversationAttachment;
use Enlivy\Organization\HelpdeskConversationParticipant;
use Enlivy\Organization\HelpdeskConversationRead;
use Enlivy\Organization\HelpdeskConversationMessageDelivery;
use Enlivy\Organization\HelpdeskInbox;
use Enlivy\Organization\HelpdeskTeammate;
use Enlivy\Organization\HelpdeskSettings;
use Enlivy\Organization\HelpdeskInboundEmail;
use Enlivy\Organization\HelpdeskInboundEmailRule;
use Enlivy\Organization\HelpdeskTeam;
use Enlivy\Organization\HelpdeskProactiveMessage;
use Enlivy\Organization\HelpdeskVisitor;
use Enlivy\Organization\HelpdeskVisitorEvent;
use Enlivy\Organization\BankAccountStatement;
use Enlivy\Organization\ContractPrefix;
use Enlivy\Organization\ContractSignature;
use Enlivy\Organization\ContractSignatureNotificationLog;
use Enlivy\Organization\ContractStatus;
use Enlivy\Organization\EventDelivery;
use Enlivy\Organization\EventDestination;
use Enlivy\Organization\EventSubscription;
use Enlivy\Organization\EventTrail;
use Enlivy\Organization\EventTrailChange;
use Enlivy\Organization\DataExport;
use Enlivy\Organization\Employment;
use Enlivy\Organization\EmploymentAgreement;
use Enlivy\Organization\EmploymentJurisdiction;
use Enlivy\Organization\File;
use Enlivy\Organization\Guideline;
use Enlivy\Organization\Invoice;
use Enlivy\Organization\InvoiceChargeLog;
use Enlivy\Organization\InvoiceNetworkExchange;
use Enlivy\Organization\InvoiceNotificationLog;
use Enlivy\Organization\InvoicePrefix;
use Enlivy\Organization\MessageDelivery;
use Enlivy\Organization\MessageSuppression;
use Enlivy\Organization\Notification;
use Enlivy\Organization\NotificationSubject;
use Enlivy\Organization\BillingPackage;
use Enlivy\Organization\BillingPackageSubscriptionTerm;
use Enlivy\Organization\BillingPackageSubscriptionTermItem;
use Enlivy\Organization\Payslip;
use Enlivy\Organization\PayslipLine;
use Enlivy\Organization\Playbook;
use Enlivy\Organization\Product;
use Enlivy\Organization\Project;
use Enlivy\Organization\ProjectMember;
use Enlivy\Organization\ProjectRole;
use Enlivy\Organization\Proposal;
use Enlivy\Organization\ProposalNotificationLog;
use Enlivy\Organization\Prospect;
use Enlivy\Organization\ProspectActivity;
use Enlivy\Organization\ProspectDuplicate;
use Enlivy\Organization\ProspectPipeline;
use Enlivy\Organization\ProspectStage;
use Enlivy\Organization\Receipt;
use Enlivy\Organization\ReceiptPrefix;
use Enlivy\Organization\ReceivedEngagementEmail;
use Enlivy\Organization\Report;
use Enlivy\Organization\ReportNotificationLog;
use Enlivy\Organization\ReportSchema;
use Enlivy\Organization\ReportSchemaField;
use Enlivy\Organization\ResourceBundle;
use Enlivy\Organization\ResourceBundleAttachment;
use Enlivy\Organization\ReusableContent;
use Enlivy\Organization\Tag;
use Enlivy\Organization\Task;
use Enlivy\Organization\TaskBoardColumn;
use Enlivy\Organization\TaskFeedEntry;
use Enlivy\Organization\TaskParticipant;
use Enlivy\Organization\TaskStage;
use Enlivy\Organization\TaxReturnCorrection;
use Enlivy\Organization\TaxReturnFile;
use Enlivy\Organization\TaxReturnFileFiling;
use Enlivy\Organization\TenantBilling;
use Enlivy\Organization\TaxClass;
use Enlivy\Organization\TaxEvent;
use Enlivy\Organization\TaxFilingJurisdiction;
use Enlivy\Organization\TaxFilingPeriod;
use Enlivy\Organization\TaxFilingPeriodPayment;
use Enlivy\Organization\TaxRate;
use Enlivy\Organization\TaxRegistration;
use Enlivy\Organization\TaxType;
use Enlivy\Organization\User as OrganizationUser;
use Enlivy\Organization\UserAddress;
use Enlivy\Organization\UserBankAccount;
use Enlivy\Organization\UserIdentityDocument;
use Enlivy\Organization\UserPaymentMethod;
use Enlivy\Organization\UserRole;
use Enlivy\Organization\UserRoleAbility;
use Enlivy\Organization\WorkingTimeDay;
use Enlivy\Organization\WorkingTimeDayBreak;
use Enlivy\Organization\WorkingTimeTerm;
use Enlivy\User;
use Enlivy\UserApp;
use Enlivy\UserAppRevision;

/**
 * Maps API object types to their corresponding PHP classes.
 *
 * This enables automatic hydration of API responses into typed objects.
 *
 * @internal
 */
final class ObjectTypes
{
    /**
     * Map of object type names to their PHP class names.
     *
     * @var array<string, class-string<ApiResource>>
     */
    private static array $typeMap = [
        // Global (non-org-scoped)
        'organization' => Organization::class,
        'user' => User::class,
        'ai_agent' => AiAgent::class,
        'oauth_token' => OAuthToken::class,
        'invitation_code' => InvitationCode::class,
        'user_app' => UserApp::class,
        'user_app_revision' => UserAppRevision::class,
        'app_registration_request' => AppRegistrationRequest::class,

        // Organization-scoped: Apps
        'app_installation' => AppInstallation::class,
        'app_install_request' => AppInstallRequest::class,

        // Organization-scoped: CRM
        'prospect' => Prospect::class,
        'prospect_activity' => ProspectActivity::class,
        'prospect_stage' => ProspectStage::class,
        'prospect_pipeline' => ProspectPipeline::class,
        'prospect_duplicate' => ProspectDuplicate::class,
        'project' => Project::class,
        'project_member' => ProjectMember::class,
        'project_role' => ProjectRole::class,

        // Organization-scoped: Users & Roles
        'organization_user' => OrganizationUser::class,
        'user_role' => UserRole::class,
        'access_grant' => AccessGrant::class,
        'user_role_ability' => UserRoleAbility::class,
        'user_address' => UserAddress::class,
        'user_payment_method' => UserPaymentMethod::class,
        'user_bank_account' => UserBankAccount::class,
        'user_identity_document' => UserIdentityDocument::class,

        // Organization-scoped: Accounting
        'invoice' => Invoice::class,
        'invoice_prefix' => InvoicePrefix::class,
        'invoice_charge_log' => InvoiceChargeLog::class,
        'invoice_notification_log' => InvoiceNotificationLog::class,
        'invoice_network_exchange' => InvoiceNetworkExchange::class,
        'receipt' => Receipt::class,
        'receipt_prefix' => ReceiptPrefix::class,
        'product' => Product::class,
        'bank_account' => BankAccount::class,
        'bank_account_statement' => BankAccountStatement::class,
        'bank_transaction' => BankTransaction::class,
        'bank_transaction_cost_type' => BankTransactionCostType::class,
        'blocked_identifier' => BlockedIdentifier::class,
        'billing_schedule' => BillingSchedule::class,
        'checkout_session' => CheckoutSession::class,

        // Organization-scoped: Contracts
        'contract' => Contract::class,
        'connection' => Connection::class,
        'contract_prefix' => ContractPrefix::class,
        'contract_status' => ContractStatus::class,
        'contract_signature' => ContractSignature::class,
        'contract_signature_notification_log' => ContractSignatureNotificationLog::class,

        // Organization-scoped: Helpdesk
        'helpdesk_conversation' => HelpdeskConversation::class,
        'helpdesk_conversation_message' => HelpdeskConversationMessage::class,
        'helpdesk_conversation_attachment' => HelpdeskConversationAttachment::class,
        'helpdesk_conversation_participant' => HelpdeskConversationParticipant::class,
        'helpdesk_conversation_read' => HelpdeskConversationRead::class,
        'helpdesk_conversation_message_delivery' => HelpdeskConversationMessageDelivery::class,
        'helpdesk_inbox' => HelpdeskInbox::class,
        'helpdesk_teammate' => HelpdeskTeammate::class,
        'helpdesk_settings' => HelpdeskSettings::class,
        'helpdesk_inbound_email' => HelpdeskInboundEmail::class,
        'helpdesk_inbound_email_rule' => HelpdeskInboundEmailRule::class,
        'helpdesk_team' => HelpdeskTeam::class,
        'helpdesk_proactive_message' => HelpdeskProactiveMessage::class,
        'helpdesk_visitor' => HelpdeskVisitor::class,
        'helpdesk_visitor_event' => HelpdeskVisitorEvent::class,

        // Organization-scoped: Tax
        'tax_class' => TaxClass::class,
        'tax_rate' => TaxRate::class,
        'tax_type' => TaxType::class,
        'tax_filing_jurisdiction' => TaxFilingJurisdiction::class,
        'tax_registration' => TaxRegistration::class,
        'tax_event' => TaxEvent::class,
        'tax_filing_period' => TaxFilingPeriod::class,
        'tax_filing_period_payment' => TaxFilingPeriodPayment::class,
        'tax_return_correction' => TaxReturnCorrection::class,
        'tax_return_file' => TaxReturnFile::class,
        'tax_return_file_filing' => TaxReturnFileFiling::class,

        // Organization-scoped: Books
        'accountant' => Accountant::class,
        'accounting_account' => AccountingAccount::class,
        'accounting_asset' => AccountingAsset::class,
        'accounting_asset_cost' => AccountingAssetCost::class,
        'accounting_book_file' => AccountingBookFile::class,
        'accounting_entry' => AccountingEntry::class,
        'accounting_fiscal_year' => AccountingFiscalYear::class,
        'accounting_profit_tax_adjustment' => AccountingProfitTaxAdjustment::class,
        'accounting_statement_fact' => AccountingStatementFact::class,
        'accounting_journal' => AccountingJournal::class,
        'accounting_opening_import' => AccountingOpeningImport::class,
        'accounting_period' => AccountingPeriod::class,
        'accounting_posting_rule' => AccountingPostingRule::class,
        'accounting_profit_tax_carryforward' => AccountingProfitTaxCarryforward::class,
        'accounting_spread' => AccountingSpread::class,
        'accounting_entry_line' => AccountingEntryLine::class,
        'accounting_sign_off' => AccountingSignOff::class,

        // Organization-scoped: Assets & Cash Registers
        'asset' => Asset::class,
        'asset_purpose' => AssetPurpose::class,
        'asset_count' => AssetCount::class,
        'asset_movement' => AssetMovement::class,
        'asset_place' => AssetPlace::class,
        'asset_type' => AssetType::class,
        'cash_register' => CashRegister::class,
        'cash_register_z_report' => CashRegisterZReport::class,

        // Organization-scoped: Engagement & Message Delivery
        'engagement_email' => EngagementEmail::class,
        'engagement_email_recipient' => EngagementEmailRecipient::class,
        'engagement_list' => EngagementList::class,
        'engagement_opt_out' => EngagementOptOut::class,
        'engagement_sequence' => EngagementSequence::class,
        'engagement_sequence_enrollment' => EngagementSequenceEnrollment::class,
        'received_engagement_email' => ReceivedEngagementEmail::class,
        'message_delivery' => MessageDelivery::class,
        'message_suppression' => MessageSuppression::class,
        'engagement_sequence_step' => EngagementSequenceStep::class,

        // Organization-scoped: Payroll
        'payslip' => Payslip::class,
        'payslip_line' => PayslipLine::class,
        'employment' => Employment::class,
        'employment_agreement' => EmploymentAgreement::class,
        'employment_jurisdiction' => EmploymentJurisdiction::class,
        'working_time_term' => WorkingTimeTerm::class,
        'working_time_day' => WorkingTimeDay::class,
        'working_time_day_break' => WorkingTimeDayBreak::class,

        // Organization-scoped: Reports
        'report' => Report::class,
        'report_notification_log' => ReportNotificationLog::class,
        'report_schema' => ReportSchema::class,
        'report_schema_field' => ReportSchemaField::class,

        // Organization-scoped: Content & Files
        'file' => File::class,
        'guideline' => Guideline::class,
        'playbook' => Playbook::class,
        'reusable_content' => ReusableContent::class,

        // Organization-scoped: Tasks
        'task' => Task::class,
        'task_stage' => TaskStage::class,
        'task_participant' => TaskParticipant::class,
        'task_board_column' => TaskBoardColumn::class,
        'task_feed_entry' => TaskFeedEntry::class,
        'comment' => Comment::class,

        // Organization-scoped: Settings & Tags
        'tag' => Tag::class,
        'notification' => Notification::class,
        'notification_subject' => NotificationSubject::class,

        // Organization-scoped: Event Delivery & Export
        'event_destination' => EventDestination::class,
        'event_delivery' => EventDelivery::class,
        'event_subscription' => EventSubscription::class,
        'event_trail' => EventTrail::class,
        'event_trail_change' => EventTrailChange::class,
        'data_export' => DataExport::class,

        // Organization-scoped: Membership & Billing
        'billing_package' => BillingPackage::class,
        'subscription_term' => BillingPackageSubscriptionTerm::class,
        'subscription_term_item' => BillingPackageSubscriptionTermItem::class,
        'proposal' => Proposal::class,
        'proposal_notification_log' => ProposalNotificationLog::class,
        'tenant_billing' => TenantBilling::class,

        // Organization-scoped: API & Integrations
        'api_credential' => ApiCredential::class,
        'resource_bundle' => ResourceBundle::class,
        'resource_bundle_attachment' => ResourceBundleAttachment::class,
    ];

    /**
     * @return class-string<ApiResource>|null
     */
    public static function getClass(string $objectType): ?string
    {
        return self::$typeMap[$objectType] ?? null;
    }

    /**
     * @param class-string<ApiResource> $class
     */
    public static function register(string $objectType, string $class): void
    {
        self::$typeMap[$objectType] = $class;
    }

    public static function has(string $objectType): bool
    {
        return isset(self::$typeMap[$objectType]);
    }
}
