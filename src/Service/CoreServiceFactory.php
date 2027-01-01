<?php

declare(strict_types=1);

namespace Enlivy\Service;

use Enlivy\Service\OAuth\OAuthTokenService;
use Enlivy\Service\Organization\Accounting\AccountantService;
use Enlivy\Service\Organization\Accounting\AccountingAccountService;
use Enlivy\Service\Organization\Accounting\AccountingAssetCostService;
use Enlivy\Service\Organization\Accounting\AccountingAssetService;
use Enlivy\Service\Organization\Accounting\AccountingBookFileService;
use Enlivy\Service\Organization\Accounting\AccountingBookService;
use Enlivy\Service\Organization\Accounting\AccountingEntryService;
use Enlivy\Service\Organization\Accounting\AccountingFiscalYearService;
use Enlivy\Service\Organization\Accounting\AccountingJournalService;
use Enlivy\Service\Organization\Accounting\AccountingOpeningImportService;
use Enlivy\Service\Organization\Accounting\AccountingPeriodService;
use Enlivy\Service\Organization\Accounting\AccountingPostingRuleService;
use Enlivy\Service\Organization\Accounting\AccountingProfitTaxAdjustmentService;
use Enlivy\Service\Organization\Accounting\AccountingProfitTaxCarryforwardService;
use Enlivy\Service\Organization\Accounting\AccountingSpreadService;
use Enlivy\Service\Organization\AnalyticsService;
use Enlivy\Service\Organization\ApiCredentialService;
use Enlivy\Service\Organization\Apps\AppInstallationService;
use Enlivy\Service\Organization\Apps\AppInstallRequestService;
use Enlivy\Service\Organization\Asset\AssetCountService;
use Enlivy\Service\Organization\Asset\AssetMovementService;
use Enlivy\Service\Organization\Asset\AssetPlaceService;
use Enlivy\Service\Organization\Asset\AssetService;
use Enlivy\Service\Organization\Asset\AssetTypeService;
use Enlivy\Service\Organization\BankAccount\BankAccountDataService;
use Enlivy\Service\Organization\BankAccount\BankAccountService;
use Enlivy\Service\Organization\BankAccount\BankTransactionCostTypeService;
use Enlivy\Service\Organization\BlockedIdentifierService;
use Enlivy\Service\Organization\BankAccount\BankTransactionService;
use Enlivy\Service\Organization\BillingScheduleService;
use Enlivy\Service\Organization\CashRegister\CashRegisterService;
use Enlivy\Service\Organization\CashRegister\CashRegisterZReportService;
use Enlivy\Service\Organization\CheckoutSessionService;
use Enlivy\Service\Organization\Contract\ContractPrefixService;
use Enlivy\Service\Organization\Contract\ContractService;
use Enlivy\Service\Organization\Contract\ContractSignatureNotificationLogService;
use Enlivy\Service\Organization\Contract\ContractSignatureService;
use Enlivy\Service\Organization\Contract\ContractStatusService;
use Enlivy\Service\Organization\EmailPreviewService;
use Enlivy\Service\Organization\Engagement\EngagementEmailService;
use Enlivy\Service\Organization\Engagement\EngagementListService;
use Enlivy\Service\Organization\Engagement\EngagementOptOutService;
use Enlivy\Service\Organization\Engagement\EngagementSequenceService;
use Enlivy\Service\Organization\EventDestinationService;
use Enlivy\Service\Organization\DataExportService;
use Enlivy\Service\Organization\FileService;
use Enlivy\Service\Organization\GuidelineService;
use Enlivy\Service\Organization\Invoice\InvoiceChargeLogService;
use Enlivy\Service\Organization\Invoice\InvoiceNetworkExchangeService;
use Enlivy\Service\Organization\Invoice\InvoiceNotificationLogService;
use Enlivy\Service\Organization\Invoice\InvoicePrefixService;
use Enlivy\Service\Organization\Invoice\InvoiceScheduledReminderService;
use Enlivy\Service\Organization\Invoice\InvoiceService;
use Enlivy\Service\Organization\MatchService;
use Enlivy\Service\Organization\MessageDelivery\MessageDeliveryService;
use Enlivy\Service\Organization\MessageDelivery\MessageSuppressionService;
use Enlivy\Service\Organization\MiscService;
use Enlivy\Service\Organization\NotificationService;
use Enlivy\Service\Organization\BillingPackage\BillingPackageService;
use Enlivy\Service\Organization\Payslip\PayslipService;
use Enlivy\Service\Organization\PlaybookService;
use Enlivy\Service\Organization\PreferenceService;
use Enlivy\Service\Organization\ProductService;
use Enlivy\Service\Organization\Project\ProjectMemberService;
use Enlivy\Service\Organization\Helpdesk\HelpdeskConversationService;
use Enlivy\Service\Organization\Helpdesk\HelpdeskConversationMessageService;
use Enlivy\Service\Organization\Helpdesk\HelpdeskConversationAttachmentService;
use Enlivy\Service\Organization\Helpdesk\HelpdeskConversationParticipantService;
use Enlivy\Service\Organization\Helpdesk\HelpdeskInboxService;
use Enlivy\Service\Organization\Helpdesk\HelpdeskTeammateService;
use Enlivy\Service\Organization\Helpdesk\HelpdeskSettingsService;
use Enlivy\Service\Organization\Helpdesk\HelpdeskInboundEmailService;
use Enlivy\Service\Organization\Helpdesk\HelpdeskInboundEmailRuleService;
use Enlivy\Service\Organization\Helpdesk\HelpdeskTeamService;
use Enlivy\Service\Organization\Helpdesk\HelpdeskProactiveMessageService;
use Enlivy\Service\Organization\Helpdesk\HelpdeskVisitorService;
use Enlivy\Service\Organization\BankAccount\BankAccountStatementService;
use Enlivy\Service\Organization\Project\ProjectProspectStageService;
use Enlivy\Service\Organization\Project\ProjectService;
use Enlivy\Service\Organization\Proposal\ProposalNotificationLogService;
use Enlivy\Service\Organization\ProposalService;
use Enlivy\Service\Organization\Prospect\ProspectActivityService;
use Enlivy\Service\Organization\Prospect\ProspectService;
use Enlivy\Service\Organization\Employment\EmploymentService;
use Enlivy\Service\Organization\Prospect\ProspectPipelineService;
use Enlivy\Service\Organization\Prospect\ProspectStageService;
use Enlivy\Service\Organization\Tax\TaxFilingService;
use Enlivy\Service\Organization\Tax\TaxReturnCorrectionService;
use Enlivy\Service\Organization\Tax\TaxReturnFileService;
use Enlivy\Service\Organization\WorkingTime\WorkingTimeDayService;
use Enlivy\Service\Organization\WorkingTime\WorkingTimeTermService;
use Enlivy\Service\Organization\Receipt\ReceiptPrefixService;
use Enlivy\Service\Organization\Receipt\ReceiptService;
use Enlivy\Service\Organization\Report\ReportSchemaFieldService;
use Enlivy\Service\Organization\Report\ReportSchemaService;
use Enlivy\Service\Organization\Report\ReportNotificationLogService;
use Enlivy\Service\Organization\Report\ReportService;
use Enlivy\Service\Organization\ResourceBundle\ResourceBundleAttachmentService;
use Enlivy\Service\Organization\ResourceBundle\ResourceBundleService;
use Enlivy\Service\Organization\AccessGrantService;
use Enlivy\Service\Organization\Project\ProjectRoleService;
use Enlivy\Service\Organization\ReusableContentService;
use Enlivy\Service\Organization\SearchService;
use Enlivy\Service\Organization\ServiceIntegration\ServiceIntegrationAnafService;
use Enlivy\Service\Organization\ServiceIntegration\ServiceIntegrationService;
use Enlivy\Service\Organization\ServiceIntegration\ServiceIntegrationSlackService;
use Enlivy\Service\Organization\ServiceIntegration\ServiceIntegrationStripeService;
use Enlivy\Service\Organization\SettingLocalizationService;
use Enlivy\Service\Organization\SettingService;
use Enlivy\Service\Organization\StripeWebhookCallbackService;
use Enlivy\Service\Organization\TagService;
use Enlivy\Service\Organization\TrashedItemsService;
use Enlivy\Service\Organization\Task\TaskCommentService;
use Enlivy\Service\Organization\Task\TaskService;
use Enlivy\Service\Organization\Task\TaskStageService;
use Enlivy\Service\Organization\TenantBilling\TenantBillingInvoiceService;
use Enlivy\Service\Organization\TenantBilling\TenantBillingPaymentMethodService;
use Enlivy\Service\Organization\TenantBilling\TenantBillingService;
use Enlivy\Service\Organization\TenantBilling\TenantBillingTrialService;
use Enlivy\Service\Organization\Tax\TaxClassService;
use Enlivy\Service\Organization\Tax\TaxEventService;
use Enlivy\Service\Organization\Tax\TaxFilingJurisdictionService;
use Enlivy\Service\Organization\Tax\TaxFilingPeriodPaymentService;
use Enlivy\Service\Organization\Tax\TaxFilingPeriodService;
use Enlivy\Service\Organization\Tax\TaxRateService;
use Enlivy\Service\Organization\Tax\TaxRegistrationService;
use Enlivy\Service\Organization\Tax\TaxTypeService;
use Enlivy\Service\Organization\UserAddressService;
use Enlivy\Service\Organization\UserBankAccountService;
use Enlivy\Service\Organization\UserClientPortalSessionService;
use Enlivy\Service\Organization\UserIdentityDocumentService;
use Enlivy\Service\Organization\UserPaymentMethodService;
use Enlivy\Service\Organization\UserOrganizationSettingService;
use Enlivy\Service\Organization\UserPortalDomainService;
use Enlivy\Service\Organization\UserRoleAbilityService;
use Enlivy\Service\Organization\UserRoleService;
use Enlivy\Service\Organization\UserService as OrganizationUserService;

/**
 * @internal
 */
class CoreServiceFactory extends AbstractServiceFactory
{
    protected function getServiceMap(): array
    {
        return [
            // Non-org-scoped
            'authentication' => AuthenticationService::class,
            'organizations' => OrganizationService::class,
            'users' => UserService::class,
            'aiAgents' => AiAgentService::class,
            'oauthTokens' => OAuthTokenService::class,
            'invitationCodes' => InvitationCodeService::class,
            'serviceIntegration' => ServiceIntegrationService::class,
            'frontend' => FrontendService::class,
            'discovery' => DiscoveryService::class,
            'userOrganizationSettings' => UserOrganizationSettingService::class,
            'userApps' => UserAppService::class,
            'appRegistrationRequests' => AppRegistrationRequestService::class,

            // Org-scoped: Apps
            'appInstallations' => AppInstallationService::class,
            'appInstallRequests' => AppInstallRequestService::class,

            // Org-scoped: CRM
            'prospects' => ProspectService::class,
            'prospectActivities' => ProspectActivityService::class,
            'prospectStages' => ProspectStageService::class,
            'prospectPipelines' => ProspectPipelineService::class,
            'projects' => ProjectService::class,
            'projectMembers' => ProjectMemberService::class,
            'projectRoles' => ProjectRoleService::class,
            'projectProspectStages' => ProjectProspectStageService::class,

            // Org-scoped: Users & Roles
            'organizationUsers' => OrganizationUserService::class,
            'userRoles' => UserRoleService::class,
            'userRoleAbilities' => UserRoleAbilityService::class,
            'accessGrants' => AccessGrantService::class,
            'userAddresses' => UserAddressService::class,
            'userPaymentMethods' => UserPaymentMethodService::class,
            'userBankAccounts' => UserBankAccountService::class,
            'userIdentityDocuments' => UserIdentityDocumentService::class,

            // Org-scoped: Accounting
            'invoices' => InvoiceService::class,
            'invoicePrefixes' => InvoicePrefixService::class,
            'invoiceChargeLogs' => InvoiceChargeLogService::class,
            'invoiceNotificationLogs' => InvoiceNotificationLogService::class,
            'invoiceScheduledReminders' => InvoiceScheduledReminderService::class,
            'invoiceNetworkExchanges' => InvoiceNetworkExchangeService::class,
            'receipts' => ReceiptService::class,
            'receiptPrefixes' => ReceiptPrefixService::class,
            'products' => ProductService::class,
            'bankAccounts' => BankAccountService::class,
            'bankAccountStatements' => BankAccountStatementService::class,
            'bankTransactions' => BankTransactionService::class,
            'bankTransactionCostTypes' => BankTransactionCostTypeService::class,
            'blockedIdentifiers' => BlockedIdentifierService::class,
            'bankAccountData' => BankAccountDataService::class,
            'billingSchedules' => BillingScheduleService::class,
            'checkoutSessions' => CheckoutSessionService::class,

            // Org-scoped: Contracts
            'contracts' => ContractService::class,
            'contractPrefixes' => ContractPrefixService::class,
            'contractStatuses' => ContractStatusService::class,
            'contractSignatures' => ContractSignatureService::class,
            'contractSignatureNotificationLogs' => ContractSignatureNotificationLogService::class,

            // Org-scoped: Helpdesk
            'helpdeskConversations' => HelpdeskConversationService::class,
            'helpdeskConversationMessages' => HelpdeskConversationMessageService::class,
            'helpdeskConversationAttachments' => HelpdeskConversationAttachmentService::class,
            'helpdeskConversationParticipants' => HelpdeskConversationParticipantService::class,
            'helpdeskInboxes' => HelpdeskInboxService::class,
            'helpdeskTeammates' => HelpdeskTeammateService::class,
            'helpdeskSettings' => HelpdeskSettingsService::class,
            'helpdeskInboundEmails' => HelpdeskInboundEmailService::class,
            'helpdeskInboundEmailRules' => HelpdeskInboundEmailRuleService::class,
            'helpdeskTeams' => HelpdeskTeamService::class,
            'helpdeskProactiveMessages' => HelpdeskProactiveMessageService::class,
            'helpdeskVisitors' => HelpdeskVisitorService::class,

            // Org-scoped: Tax
            'taxClasses' => TaxClassService::class,
            'taxRates' => TaxRateService::class,
            'taxTypes' => TaxTypeService::class,
            'taxFilingJurisdictions' => TaxFilingJurisdictionService::class,
            'taxRegistrations' => TaxRegistrationService::class,
            'taxEvents' => TaxEventService::class,
            'taxFilingPeriods' => TaxFilingPeriodService::class,
            'taxFilingPeriodPayments' => TaxFilingPeriodPaymentService::class,
            'taxFilings' => TaxFilingService::class,
            'taxReturnCorrections' => TaxReturnCorrectionService::class,
            'taxReturnFiles' => TaxReturnFileService::class,

            // Organization-scoped: Books
            'accountants' => AccountantService::class,
            'accountingAccounts' => AccountingAccountService::class,
            'accountingAssets' => AccountingAssetService::class,
            'accountingAssetCosts' => AccountingAssetCostService::class,
            'accountingBooks' => AccountingBookService::class,
            'accountingBookFiles' => AccountingBookFileService::class,
            'accountingEntries' => AccountingEntryService::class,
            'accountingFiscalYears' => AccountingFiscalYearService::class,
            'accountingJournals' => AccountingJournalService::class,
            'accountingOpeningImports' => AccountingOpeningImportService::class,
            'accountingPeriods' => AccountingPeriodService::class,
            'accountingPostingRules' => AccountingPostingRuleService::class,
            'accountingProfitTaxAdjustments' => AccountingProfitTaxAdjustmentService::class,
            'accountingProfitTaxCarryforwards' => AccountingProfitTaxCarryforwardService::class,
            'accountingSpreads' => AccountingSpreadService::class,

            // Organization-scoped: Assets & Cash Registers
            'assets' => AssetService::class,
            'assetCounts' => AssetCountService::class,
            'assetMovements' => AssetMovementService::class,
            'assetPlaces' => AssetPlaceService::class,
            'assetTypes' => AssetTypeService::class,
            'cashRegisters' => CashRegisterService::class,
            'cashRegisterZReports' => CashRegisterZReportService::class,

            // Organization-scoped: Engagement & Message Delivery
            'engagementEmails' => EngagementEmailService::class,
            'engagementLists' => EngagementListService::class,
            'engagementOptOuts' => EngagementOptOutService::class,
            'engagementSequences' => EngagementSequenceService::class,
            'messageDeliveries' => MessageDeliveryService::class,
            'messageSuppressions' => MessageSuppressionService::class,

            // Org-scoped: Payroll
            'payslips' => PayslipService::class,
            'employments' => EmploymentService::class,
            'workingTimeTerms' => WorkingTimeTermService::class,
            'workingTimeDays' => WorkingTimeDayService::class,

            // Org-scoped: Reports
            'reports' => ReportService::class,
            'reportNotificationLogs' => ReportNotificationLogService::class,
            'reportSchemas' => ReportSchemaService::class,
            'reportSchemaFields' => ReportSchemaFieldService::class,

            // Org-scoped: Content & Files
            'files' => FileService::class,
            'guidelines' => GuidelineService::class,
            'playbooks' => PlaybookService::class,
            'reusableContent' => ReusableContentService::class,
            'emailPreviews' => EmailPreviewService::class,

            // Org-scoped: Tasks
            'tasks' => TaskService::class,
            'taskStages' => TaskStageService::class,
            'taskComments' => TaskCommentService::class,

            // Org-scoped: Settings & Tags
            'tags' => TagService::class,
            'settings' => SettingService::class,
            'settingLocalizations' => SettingLocalizationService::class,
            'preferences' => PreferenceService::class,
            'notifications' => NotificationService::class,
            'trashedItems' => TrashedItemsService::class,

            // Org-scoped: Event Delivery & Export
            'eventDestinations' => EventDestinationService::class,
            'dataExports' => DataExportService::class,

            // Org-scoped: Portal
            'userClientPortalSessions' => UserClientPortalSessionService::class,
            'userPortalDomain' => UserPortalDomainService::class,

            // Org-scoped: Billing
            'billingPackages' => BillingPackageService::class,
            'proposals' => ProposalService::class,
            'proposalNotificationLogs' => ProposalNotificationLogService::class,
            'tenantBilling' => TenantBillingService::class,
            'tenantBillingTrial' => TenantBillingTrialService::class,
            'tenantBillingPaymentMethods' => TenantBillingPaymentMethodService::class,
            'tenantBillingInvoices' => TenantBillingInvoiceService::class,

            // Org-scoped: Search & AI
            'search' => SearchService::class,
            'match' => MatchService::class,
            'misc' => MiscService::class,
            'analytics' => AnalyticsService::class,

            // Org-scoped: API & Integrations
            'apiCredentials' => ApiCredentialService::class,
            'resourceBundles' => ResourceBundleService::class,
            'resourceBundleAttachments' => ResourceBundleAttachmentService::class,
            'stripeWebhookCallbacks' => StripeWebhookCallbackService::class,
            'serviceIntegrationAnaf' => ServiceIntegrationAnafService::class,
            'serviceIntegrationSlack' => ServiceIntegrationSlackService::class,
            'serviceIntegrationStripe' => ServiceIntegrationStripeService::class,
        ];
    }
}
