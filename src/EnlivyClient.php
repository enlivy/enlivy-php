<?php

declare(strict_types=1);

namespace Enlivy;

use Enlivy\Service;

/**
 * Global services:
 * @property Service\AuthenticationService $authentication
 * @property Service\OrganizationService $organizations
 * @property Service\UserService $users
 * @property Service\AiAgentService $aiAgents
 * @property Service\InvitationCodeService $invitationCodes
 * @property Service\FrontendService $frontend
 * @property Service\DiscoveryService $discovery
 * @property Service\OAuth\OAuthTokenService $oauthTokens
 * @property Service\UserAppService $userApps
 * @property Service\AppRegistrationRequestService $appRegistrationRequests
 *
 * Organization-scoped services - Apps:
 * @property Service\Organization\Apps\AppInstallationService $appInstallations
 * @property Service\Organization\Apps\AppInstallRequestService $appInstallRequests
 *
 * Organization-scoped services - Users & Roles:
 * @property Service\Organization\UserService $organizationUsers
 * @property Service\Organization\UserRoleService $userRoles
 * @property Service\Organization\UserRoleAbilityService $userRoleAbilities
 * @property Service\Organization\AccessGrantService $accessGrants
 * @property Service\Organization\UserAddressService $userAddresses
 * @property Service\Organization\UserPaymentMethodService $userPaymentMethods
 * @property Service\Organization\UserBankAccountService $userBankAccounts
 * @property Service\Organization\UserIdentityDocumentService $userIdentityDocuments
 * @property Service\Organization\UserOrganizationSettingService $userOrganizationSettings
 *
 * Organization-scoped services - CRM:
 * @property Service\Organization\Prospect\ProspectService $prospects
 * @property Service\Organization\Prospect\ProspectActivityService $prospectActivities
 * @property Service\Organization\Prospect\ProspectStageService $prospectStages
 * @property Service\Organization\Prospect\ProspectPipelineService $prospectPipelines
 * @property Service\Organization\Project\ProjectService $projects
 * @property Service\Organization\Project\ProjectMemberService $projectMembers
 * @property Service\Organization\Project\ProjectRoleService $projectRoles
 * @property Service\Organization\Project\ProjectProspectStageService $projectProspectStages
 *
 * Organization-scoped services - Accounting:
 * @property Service\Organization\Invoice\InvoiceService $invoices
 * @property Service\Organization\Invoice\InvoicePrefixService $invoicePrefixes
 * @property Service\Organization\Invoice\InvoiceChargeLogService $invoiceChargeLogs
 * @property Service\Organization\Invoice\InvoiceNotificationLogService $invoiceNotificationLogs
 * @property Service\Organization\Invoice\InvoiceScheduledReminderService $invoiceScheduledReminders
 * @property Service\Organization\Invoice\InvoiceNetworkExchangeService $invoiceNetworkExchanges
 * @property Service\Organization\Receipt\ReceiptService $receipts
 * @property Service\Organization\Receipt\ReceiptPrefixService $receiptPrefixes
 * @property Service\Organization\ProductService $products
 * @property Service\Organization\BankAccount\BankAccountService $bankAccounts
 * @property Service\Organization\BankAccount\BankAccountStatementService $bankAccountStatements
 * @property Service\Organization\BankAccount\BankTransactionService $bankTransactions
 * @property Service\Organization\BankAccount\BankTransactionCostTypeService $bankTransactionCostTypes
 * @property Service\Organization\BankAccount\BankAccountDataService $bankAccountData
 * @property Service\Organization\BillingScheduleService $billingSchedules
 * @property Service\Organization\CheckoutSessionService $checkoutSessions
 *
 * Organization-scoped services - Contracts:
 * @property Service\Organization\Contract\ContractService $contracts
 * @property Service\Organization\Contract\ContractPrefixService $contractPrefixes
 * @property Service\Organization\Contract\ContractStatusService $contractStatuses
 * @property Service\Organization\Contract\ContractSignatureService $contractSignatures
 * @property Service\Organization\Contract\ContractSignatureNotificationLogService $contractSignatureNotificationLogs
 *
 * Organization-scoped services - Helpdesk:
 * @property Service\Organization\Helpdesk\HelpdeskConversationService $helpdeskConversations
 * @property Service\Organization\Helpdesk\HelpdeskConversationMessageService $helpdeskConversationMessages
 * @property Service\Organization\Helpdesk\HelpdeskConversationAttachmentService $helpdeskConversationAttachments
 * @property Service\Organization\Helpdesk\HelpdeskConversationParticipantService $helpdeskConversationParticipants
 * @property Service\Organization\Helpdesk\HelpdeskInboxService $helpdeskInboxes
 * @property Service\Organization\Helpdesk\HelpdeskTeammateService $helpdeskTeammates
 * @property Service\Organization\Helpdesk\HelpdeskSettingsService $helpdeskSettings
 * @property Service\Organization\Helpdesk\HelpdeskInboundEmailService $helpdeskInboundEmails
 * @property Service\Organization\Helpdesk\HelpdeskInboundEmailRuleService $helpdeskInboundEmailRules
 * @property Service\Organization\Helpdesk\HelpdeskTeamService $helpdeskTeams
 * @property Service\Organization\Helpdesk\HelpdeskProactiveMessageService $helpdeskProactiveMessages
 * @property Service\Organization\Helpdesk\HelpdeskVisitorService $helpdeskVisitors
 *
 * Organization-scoped services - Tax:
 * @property Service\Organization\Tax\TaxClassService $taxClasses
 * @property Service\Organization\Tax\TaxRateService $taxRates
 * @property Service\Organization\Tax\TaxTypeService $taxTypes
 * @property Service\Organization\Tax\TaxFilingJurisdictionService $taxFilingJurisdictions
 * @property Service\Organization\Tax\TaxRegistrationService $taxRegistrations
 * @property Service\Organization\Tax\TaxEventService $taxEvents
 * @property Service\Organization\Tax\TaxFilingPeriodService $taxFilingPeriods
 * @property Service\Organization\Tax\TaxFilingPeriodPaymentService $taxFilingPeriodPayments
 * @property Service\Organization\Tax\TaxFilingService $taxFilings
 * @property Service\Organization\Tax\TaxReturnCorrectionService $taxReturnCorrections
 * @property Service\Organization\Tax\TaxReturnFileService $taxReturnFiles
 *
 * Organization-scoped services - Books:
 * @property Service\Organization\Accounting\AccountantService $accountants
 * @property Service\Organization\Accounting\AccountingAccountService $accountingAccounts
 * @property Service\Organization\Accounting\AccountingAssetService $accountingAssets
 * @property Service\Organization\Accounting\AccountingAssetCostService $accountingAssetCosts
 * @property Service\Organization\Accounting\AccountingBookService $accountingBooks
 * @property Service\Organization\Accounting\AccountingBookFileService $accountingBookFiles
 * @property Service\Organization\Accounting\AccountingEntryService $accountingEntries
 * @property Service\Organization\Accounting\AccountingFiscalYearService $accountingFiscalYears
 * @property Service\Organization\Accounting\AccountingJournalService $accountingJournals
 * @property Service\Organization\Accounting\AccountingOpeningImportService $accountingOpeningImports
 * @property Service\Organization\Accounting\AccountingPeriodService $accountingPeriods
 * @property Service\Organization\Accounting\AccountingPostingRuleService $accountingPostingRules
 * @property Service\Organization\Accounting\AccountingProfitTaxAdjustmentService $accountingProfitTaxAdjustments
 * @property Service\Organization\Accounting\AccountingProfitTaxCarryforwardService $accountingProfitTaxCarryforwards
 * @property Service\Organization\Accounting\AccountingSpreadService $accountingSpreads
 *
 * Organization-scoped services - Assets & Cash Registers:
 * @property Service\Organization\Asset\AssetService $assets
 * @property Service\Organization\Asset\AssetCountService $assetCounts
 * @property Service\Organization\Asset\AssetMovementService $assetMovements
 * @property Service\Organization\Asset\AssetPlaceService $assetPlaces
 * @property Service\Organization\Asset\AssetTypeService $assetTypes
 * @property Service\Organization\CashRegister\CashRegisterService $cashRegisters
 * @property Service\Organization\CashRegister\CashRegisterZReportService $cashRegisterZReports
 *
 * Organization-scoped services - Engagement & Message Delivery:
 * @property Service\Organization\Engagement\EngagementEmailService $engagementEmails
 * @property Service\Organization\Engagement\EngagementListService $engagementLists
 * @property Service\Organization\Engagement\EngagementOptOutService $engagementOptOuts
 * @property Service\Organization\Engagement\EngagementSequenceService $engagementSequences
 * @property Service\Organization\MessageDelivery\MessageDeliveryService $messageDeliveries
 * @property Service\Organization\MessageDelivery\MessageSuppressionService $messageSuppressions
 *
 * Organization-scoped services - Payroll:
 * @property Service\Organization\Payslip\PayslipService $payslips
 * @property Service\Organization\Employment\EmploymentService $employments
 * @property Service\Organization\WorkingTime\WorkingTimeTermService $workingTimeTerms
 * @property Service\Organization\WorkingTime\WorkingTimeDayService $workingTimeDays
 *
 * Organization-scoped services - Reports:
 * @property Service\Organization\Report\ReportService $reports
 * @property Service\Organization\Report\ReportNotificationLogService $reportNotificationLogs
 * @property Service\Organization\Report\ReportSchemaService $reportSchemas
 * @property Service\Organization\Report\ReportSchemaFieldService $reportSchemaFields
 *
 * Organization-scoped services - Content & Files:
 * @property Service\Organization\FileService $files
 * @property Service\Organization\GuidelineService $guidelines
 * @property Service\Organization\PlaybookService $playbooks
 * @property Service\Organization\ReusableContentService $reusableContent
 * @property Service\Organization\EmailPreviewService $emailPreviews
 *
 * Organization-scoped services - Tasks:
 * @property Service\Organization\Task\TaskService $tasks
 * @property Service\Organization\Task\TaskStageService $taskStages
 * @property Service\Organization\Task\TaskCommentService $taskComments
 *
 * Organization-scoped services - Settings & Tags:
 * @property Service\Organization\TagService $tags
 * @property Service\Organization\SettingService $settings
 * @property Service\Organization\SettingLocalizationService $settingLocalizations
 * @property Service\Organization\PreferenceService $preferences
 * @property Service\Organization\NotificationService $notifications
 * @property Service\Organization\BlockedIdentifierService $blockedIdentifiers
 * @property Service\Organization\TrashedItemsService $trashedItems
 *
 * Organization-scoped services - Event Delivery & Export:
 * @property Service\Organization\EventDestinationService $eventDestinations
 * @property Service\Organization\DataExportService $dataExports
 *
 * Organization-scoped services - Portal:
 * @property Service\Organization\UserClientPortalSessionService $userClientPortalSessions
 * @property Service\Organization\UserPortalDomainService $userPortalDomain
 *
 * Organization-scoped services - Billing:
 * @property Service\Organization\BillingPackage\BillingPackageService $billingPackages
 * @property Service\Organization\ProposalService $proposals
 * @property Service\Organization\Proposal\ProposalNotificationLogService $proposalNotificationLogs
 * @property Service\Organization\TenantBilling\TenantBillingService $tenantBilling
 * @property Service\Organization\TenantBilling\TenantBillingTrialService $tenantBillingTrial
 * @property Service\Organization\TenantBilling\TenantBillingPaymentMethodService $tenantBillingPaymentMethods
 * @property Service\Organization\TenantBilling\TenantBillingInvoiceService $tenantBillingInvoices
 *
 * Organization-scoped services - Search & AI:
 * @property Service\Organization\SearchService $search
 * @property Service\Organization\MatchService $match
 * @property Service\Organization\MiscService $misc
 * @property Service\Organization\AnalyticsService $analytics
 *
 * Organization-scoped services - API & Integrations:
 * @property Service\Organization\ApiCredentialService $apiCredentials
 * @property Service\Organization\ResourceBundle\ResourceBundleService $resourceBundles
 * @property Service\Organization\ResourceBundle\ResourceBundleAttachmentService $resourceBundleAttachments
 * @property Service\Organization\StripeWebhookCallbackService $stripeWebhookCallbacks
 * @property Service\Organization\ServiceIntegration\ServiceIntegrationService $serviceIntegration
 * @property Service\Organization\ServiceIntegration\ServiceIntegrationAnafService $serviceIntegrationAnaf
 * @property Service\Organization\ServiceIntegration\ServiceIntegrationSlackService $serviceIntegrationSlack
 * @property Service\Organization\ServiceIntegration\ServiceIntegrationStripeService $serviceIntegrationStripe
 */
class EnlivyClient extends BaseEnlivyClient {}
