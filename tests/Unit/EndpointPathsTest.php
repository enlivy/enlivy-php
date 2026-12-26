<?php

declare(strict_types=1);

namespace Enlivy\Tests\Unit;

use Enlivy\EnlivyClient;
use Enlivy\EnlivyPortalClient;
use Enlivy\Tests\Mock\MockHttpClient;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class EndpointPathsTest extends TestCase
{
    /** @return iterable<string, array{string, string, string, string}> */
    public static function organizationEndpoints(): iterable
    {
        yield 'frontend->taxCoverage' => ['frontend', 'taxCoverage', 'GET', '/frontend/tax-coverage/id_1'];
        yield 'discovery->program' => ['discovery', 'program', 'GET', '/discovery/program'];
        yield 'discovery->topic' => ['discovery', 'topic', 'GET', '/discovery/id_1'];
        yield 'discovery->topicSection' => ['discovery', 'topicSection', 'GET', '/discovery/id_1/id_2'];
        yield 'invoices->updateTaxTreatment' => ['invoices', 'updateTaxTreatment', 'PUT', '/organizations/org_default/invoices/id_1/tax-treatment'];
        yield 'invoiceNetworkExchanges->respond' => ['invoiceNetworkExchanges', 'respond', 'POST', '/organizations/org_default/invoices/network-exchanges/id_1/responses'];
        yield 'invoiceNetworkExchanges->resolve' => ['invoiceNetworkExchanges', 'resolve', 'POST', '/organizations/org_default/invoices/network-exchanges/id_1/resolve'];
        yield 'bankTransactions->eventTrails' => ['bankTransactions', 'eventTrails', 'GET', '/organizations/org_default/bank-transactions/event-trails'];
        yield 'bankTransactions->retrieveEventTrail' => ['bankTransactions', 'retrieveEventTrail', 'GET', '/organizations/org_default/bank-transactions/event-trails/id_1'];
        yield 'taxFilingJurisdictions->list' => ['taxFilingJurisdictions', 'list', 'GET', '/organizations/org_default/tax-filings/jurisdictions'];
        yield 'taxFilingJurisdictions->retrieve' => ['taxFilingJurisdictions', 'retrieve', 'GET', '/organizations/org_default/tax-filings/jurisdictions/id_1'];
        yield 'taxFilingJurisdictions->create' => ['taxFilingJurisdictions', 'create', 'POST', '/organizations/org_default/tax-filings/jurisdictions'];
        yield 'taxFilingJurisdictions->update' => ['taxFilingJurisdictions', 'update', 'PUT', '/organizations/org_default/tax-filings/jurisdictions/id_1'];
        yield 'taxFilingJurisdictions->delete' => ['taxFilingJurisdictions', 'delete', 'DELETE', '/organizations/org_default/tax-filings/jurisdictions/id_1'];
        yield 'taxEvents->extract' => ['taxEvents', 'extract', 'POST', '/organizations/org_default/tax-events/extract'];
        yield 'taxFilingPeriods->list' => ['taxFilingPeriods', 'list', 'GET', '/organizations/org_default/tax-filings/periods'];
        yield 'taxFilingPeriods->retrieve' => ['taxFilingPeriods', 'retrieve', 'GET', '/organizations/org_default/tax-filings/periods/id_1'];
        yield 'taxFilingPeriods->create' => ['taxFilingPeriods', 'create', 'POST', '/organizations/org_default/tax-filings/periods'];
        yield 'taxFilingPeriods->update' => ['taxFilingPeriods', 'update', 'PUT', '/organizations/org_default/tax-filings/periods/id_1'];
        yield 'taxFilingPeriods->delete' => ['taxFilingPeriods', 'delete', 'DELETE', '/organizations/org_default/tax-filings/periods/id_1'];
        yield 'taxFilingPeriods->acceptComputed' => ['taxFilingPeriods', 'acceptComputed', 'POST', '/organizations/org_default/tax-filings/periods/id_1/accept-computed'];
        yield 'taxFilingPeriods->returnView' => ['taxFilingPeriods', 'returnView', 'GET', '/organizations/org_default/tax-filings/periods/id_1/return'];
        yield 'taxFilingPeriods->returnFileInputs' => ['taxFilingPeriods', 'returnFileInputs', 'GET', '/organizations/org_default/tax-filings/periods/id_1/return-file'];
        yield 'taxFilingPeriods->previewReturnFile' => ['taxFilingPeriods', 'previewReturnFile', 'POST', '/organizations/org_default/tax-filings/periods/id_1/return-file/preview'];
        yield 'taxFilingPeriods->confirmReturnFile' => ['taxFilingPeriods', 'confirmReturnFile', 'POST', '/organizations/org_default/tax-filings/periods/id_1/return-file/confirmation'];
        yield 'taxFilingPeriods->writeReturnFile' => ['taxFilingPeriods', 'writeReturnFile', 'POST', '/organizations/org_default/tax-filings/periods/id_1/return-file'];
        yield 'taxFilingPeriods->salesJournal' => ['taxFilingPeriods', 'salesJournal', 'GET', '/organizations/org_default/tax-filings/periods/id_1/sales-journal'];
        yield 'taxFilingPeriods->purchaseJournal' => ['taxFilingPeriods', 'purchaseJournal', 'GET', '/organizations/org_default/tax-filings/periods/id_1/purchase-journal'];
        yield 'taxFilingPeriods->reconciliations' => ['taxFilingPeriods', 'reconciliations', 'GET', '/organizations/org_default/tax-filings/periods/id_1/reconciliations'];
        yield 'taxFilingPeriods->eventTrails' => ['taxFilingPeriods', 'eventTrails', 'GET', '/organizations/org_default/tax-filings/periods/event-trails'];
        yield 'taxFilingPeriods->retrieveEventTrail' => ['taxFilingPeriods', 'retrieveEventTrail', 'GET', '/organizations/org_default/tax-filings/periods/event-trails/id_1'];
        yield 'taxFilingPeriods->restore' => ['taxFilingPeriods', 'restore', 'POST', '/organizations/org_default/tax-filings/periods/restore/id_1'];
        yield 'taxFilingPeriodPayments->list' => ['taxFilingPeriodPayments', 'list', 'GET', '/organizations/org_default/tax-filings/periods/id_1/payments'];
        yield 'taxFilingPeriodPayments->create' => ['taxFilingPeriodPayments', 'create', 'POST', '/organizations/org_default/tax-filings/periods/id_1/payments'];
        yield 'taxFilingPeriodPayments->retrieve' => ['taxFilingPeriodPayments', 'retrieve', 'GET', '/organizations/org_default/tax-filings/periods/id_1/payments/id_2'];
        yield 'taxFilingPeriodPayments->update' => ['taxFilingPeriodPayments', 'update', 'PUT', '/organizations/org_default/tax-filings/periods/id_1/payments/id_2'];
        yield 'taxFilingPeriodPayments->delete' => ['taxFilingPeriodPayments', 'delete', 'DELETE', '/organizations/org_default/tax-filings/periods/id_1/payments/id_2'];
        yield 'taxFilingPeriodPayments->restore' => ['taxFilingPeriodPayments', 'restore', 'POST', '/organizations/org_default/tax-filings/periods/id_1/payments/restore/id_2'];
        yield 'taxFilingPeriodPayments->eventTrails' => ['taxFilingPeriodPayments', 'eventTrails', 'GET', '/organizations/org_default/tax-filings/periods/payments/event-trails'];
        yield 'taxFilingPeriodPayments->retrieveEventTrail' => ['taxFilingPeriodPayments', 'retrieveEventTrail', 'GET', '/organizations/org_default/tax-filings/periods/payments/event-trails/id_1'];
        yield 'taxFilings->coverage' => ['taxFilings', 'coverage', 'GET', '/organizations/org_default/tax-filings/coverage'];
        yield 'taxFilings->reconciliations' => ['taxFilings', 'reconciliations', 'GET', '/organizations/org_default/tax-filings/reconciliations'];
        yield 'taxReturnCorrections->list' => ['taxReturnCorrections', 'list', 'GET', '/organizations/org_default/tax-filings/corrections'];
        yield 'taxReturnCorrections->retrieve' => ['taxReturnCorrections', 'retrieve', 'GET', '/organizations/org_default/tax-filings/corrections/id_1'];
        yield 'taxReturnCorrections->create' => ['taxReturnCorrections', 'create', 'POST', '/organizations/org_default/tax-filings/corrections'];
        yield 'taxReturnCorrections->approve' => ['taxReturnCorrections', 'approve', 'POST', '/organizations/org_default/tax-filings/corrections/id_1/approve'];
        yield 'taxReturnCorrections->dismiss' => ['taxReturnCorrections', 'dismiss', 'POST', '/organizations/org_default/tax-filings/corrections/id_1/dismiss'];
        yield 'taxReturnFiles->list' => ['taxReturnFiles', 'list', 'GET', '/organizations/org_default/tax-filings/return-files'];
        yield 'taxReturnFiles->retrieve' => ['taxReturnFiles', 'retrieve', 'GET', '/organizations/org_default/tax-filings/return-files/id_1'];
        yield 'taxReturnFiles->create' => ['taxReturnFiles', 'create', 'POST', '/organizations/org_default/tax-filings/return-files'];
        yield 'taxReturnFiles->delete' => ['taxReturnFiles', 'delete', 'DELETE', '/organizations/org_default/tax-filings/return-files/id_1'];
        yield 'taxReturnFiles->downloadHandover' => ['taxReturnFiles', 'downloadHandover', 'GET', '/organizations/org_default/tax-filings/return-files/id_1/handover'];
        yield 'taxReturnFiles->changes' => ['taxReturnFiles', 'changes', 'GET', '/organizations/org_default/tax-filings/return-files/id_1/changes'];
        yield 'taxReturnFiles->proposeChanges' => ['taxReturnFiles', 'proposeChanges', 'POST', '/organizations/org_default/tax-filings/return-files/id_1/changes/propose'];
        yield 'taxReturnFiles->filings' => ['taxReturnFiles', 'filings', 'GET', '/organizations/org_default/tax-filings/return-files/id_1/filings'];
        yield 'taxReturnFiles->createFiling' => ['taxReturnFiles', 'createFiling', 'POST', '/organizations/org_default/tax-filings/return-files/id_1/filings'];
        yield 'taxReturnFiles->downloadFilingReceipt' => ['taxReturnFiles', 'downloadFilingReceipt', 'GET', '/organizations/org_default/tax-filings/return-files/id_1/filings/id_2/receipt'];
        yield 'taxReturnFiles->download' => ['taxReturnFiles', 'download', 'GET', '/organizations/org_default/tax-filings/return-files/id_1/download'];
        yield 'taxReturnFiles->restore' => ['taxReturnFiles', 'restore', 'POST', '/organizations/org_default/tax-filings/return-files/restore/id_1'];
        yield 'accountants->list' => ['accountants', 'list', 'GET', '/organizations/org_default/accounting/accountants'];
        yield 'accountants->retrieve' => ['accountants', 'retrieve', 'GET', '/organizations/org_default/accounting/accountants/id_1'];
        yield 'accountants->create' => ['accountants', 'create', 'POST', '/organizations/org_default/accounting/accountants'];
        yield 'accountants->update' => ['accountants', 'update', 'PUT', '/organizations/org_default/accounting/accountants/id_1'];
        yield 'accountants->eventTrails' => ['accountants', 'eventTrails', 'GET', '/organizations/org_default/accounting/accountants/event-trails'];
        yield 'accountants->retrieveEventTrail' => ['accountants', 'retrieveEventTrail', 'GET', '/organizations/org_default/accounting/accountants/event-trails/id_1'];
        yield 'accountingAccounts->list' => ['accountingAccounts', 'list', 'GET', '/organizations/org_default/accounting/accounts'];
        yield 'accountingAccounts->retrieve' => ['accountingAccounts', 'retrieve', 'GET', '/organizations/org_default/accounting/accounts/id_1'];
        yield 'accountingAccounts->create' => ['accountingAccounts', 'create', 'POST', '/organizations/org_default/accounting/accounts'];
        yield 'accountingAccounts->update' => ['accountingAccounts', 'update', 'PUT', '/organizations/org_default/accounting/accounts/id_1'];
        yield 'accountingAccounts->delete' => ['accountingAccounts', 'delete', 'DELETE', '/organizations/org_default/accounting/accounts/id_1'];
        yield 'accountingAccounts->eventTrails' => ['accountingAccounts', 'eventTrails', 'GET', '/organizations/org_default/accounting/accounts/event-trails'];
        yield 'accountingAccounts->retrieveEventTrail' => ['accountingAccounts', 'retrieveEventTrail', 'GET', '/organizations/org_default/accounting/accounts/event-trails/id_1'];
        yield 'accountingAssets->list' => ['accountingAssets', 'list', 'GET', '/organizations/org_default/accounting/assets'];
        yield 'accountingAssets->retrieve' => ['accountingAssets', 'retrieve', 'GET', '/organizations/org_default/accounting/assets/id_1'];
        yield 'accountingAssets->create' => ['accountingAssets', 'create', 'POST', '/organizations/org_default/accounting/assets'];
        yield 'accountingAssets->update' => ['accountingAssets', 'update', 'PUT', '/organizations/org_default/accounting/assets/id_1'];
        yield 'accountingAssets->delete' => ['accountingAssets', 'delete', 'DELETE', '/organizations/org_default/accounting/assets/id_1'];
        yield 'accountingAssets->createFromMovement' => ['accountingAssets', 'createFromMovement', 'POST', '/organizations/org_default/accounting/assets/from-movement'];
        yield 'accountingAssets->totals' => ['accountingAssets', 'totals', 'GET', '/organizations/org_default/accounting/assets/analytics/totals'];
        yield 'accountingAssets->eventTrails' => ['accountingAssets', 'eventTrails', 'GET', '/organizations/org_default/accounting/assets/event-trails'];
        yield 'accountingAssets->retrieveEventTrail' => ['accountingAssets', 'retrieveEventTrail', 'GET', '/organizations/org_default/accounting/assets/event-trails/id_1'];
        yield 'accountingAssetCosts->list' => ['accountingAssetCosts', 'list', 'GET', '/organizations/org_default/accounting/assets/id_1/costs'];
        yield 'accountingAssetCosts->create' => ['accountingAssetCosts', 'create', 'POST', '/organizations/org_default/accounting/assets/id_1/costs'];
        yield 'accountingAssetCosts->delete' => ['accountingAssetCosts', 'delete', 'DELETE', '/organizations/org_default/accounting/assets/id_1/costs/id_2'];
        yield 'accountingBooks->trialBalance' => ['accountingBooks', 'trialBalance', 'GET', '/organizations/org_default/accounting/books/trial-balance'];
        yield 'accountingBooks->journal' => ['accountingBooks', 'journal', 'GET', '/organizations/org_default/accounting/books/journal'];
        yield 'accountingBooks->generalLedger' => ['accountingBooks', 'generalLedger', 'GET', '/organizations/org_default/accounting/books/general-ledger'];
        yield 'accountingBooks->accountStatement' => ['accountingBooks', 'accountStatement', 'GET', '/organizations/org_default/accounting/books/account-statement'];
        yield 'accountingBooks->moneyJournal' => ['accountingBooks', 'moneyJournal', 'GET', '/organizations/org_default/accounting/books/money-journal'];
        yield 'accountingBooks->partnerBalances' => ['accountingBooks', 'partnerBalances', 'GET', '/organizations/org_default/accounting/books/partner-balances'];
        yield 'accountingBooks->partnerStatement' => ['accountingBooks', 'partnerStatement', 'GET', '/organizations/org_default/accounting/books/partner-statement'];
        yield 'accountingBooks->inventoryRegister' => ['accountingBooks', 'inventoryRegister', 'GET', '/organizations/org_default/accounting/books/inventory-register'];
        yield 'accountingBooks->financialStatements' => ['accountingBooks', 'financialStatements', 'GET', '/organizations/org_default/accounting/books/financial-statements'];
        yield 'accountingBooks->goodsCard' => ['accountingBooks', 'goodsCard', 'GET', '/organizations/org_default/accounting/books/goods-card'];
        yield 'accountingBooks->goodsBalance' => ['accountingBooks', 'goodsBalance', 'GET', '/organizations/org_default/accounting/books/goods-balance'];
        yield 'accountingBookFiles->list' => ['accountingBookFiles', 'list', 'GET', '/organizations/org_default/accounting/book-files'];
        yield 'accountingBookFiles->retrieve' => ['accountingBookFiles', 'retrieve', 'GET', '/organizations/org_default/accounting/book-files/id_1'];
        yield 'accountingBookFiles->create' => ['accountingBookFiles', 'create', 'POST', '/organizations/org_default/accounting/book-files'];
        yield 'accountingBookFiles->createSignedCopy' => ['accountingBookFiles', 'createSignedCopy', 'POST', '/organizations/org_default/accounting/book-files/signed-copies'];
        yield 'accountingBookFiles->delete' => ['accountingBookFiles', 'delete', 'DELETE', '/organizations/org_default/accounting/book-files/id_1'];
        yield 'accountingBookFiles->eventTrails' => ['accountingBookFiles', 'eventTrails', 'GET', '/organizations/org_default/accounting/book-files/event-trails'];
        yield 'accountingBookFiles->retrieveEventTrail' => ['accountingBookFiles', 'retrieveEventTrail', 'GET', '/organizations/org_default/accounting/book-files/event-trails/id_1'];
        yield 'accountingBookFiles->download' => ['accountingBookFiles', 'download', 'GET', '/organizations/org_default/accounting/book-files/id_1/download'];
        yield 'accountingBookFiles->restore' => ['accountingBookFiles', 'restore', 'POST', '/organizations/org_default/accounting/book-files/restore/id_1'];
        yield 'accountingEntries->list' => ['accountingEntries', 'list', 'GET', '/organizations/org_default/accounting/entries'];
        yield 'accountingEntries->retrieve' => ['accountingEntries', 'retrieve', 'GET', '/organizations/org_default/accounting/entries/id_1'];
        yield 'accountingEntries->create' => ['accountingEntries', 'create', 'POST', '/organizations/org_default/accounting/entries'];
        yield 'accountingEntries->update' => ['accountingEntries', 'update', 'PUT', '/organizations/org_default/accounting/entries/id_1'];
        yield 'accountingEntries->delete' => ['accountingEntries', 'delete', 'DELETE', '/organizations/org_default/accounting/entries/id_1'];
        yield 'accountingEntries->post' => ['accountingEntries', 'post', 'POST', '/organizations/org_default/accounting/entries/id_1/post'];
        yield 'accountingEntries->unpost' => ['accountingEntries', 'unpost', 'POST', '/organizations/org_default/accounting/entries/id_1/unpost'];
        yield 'accountingEntries->reverse' => ['accountingEntries', 'reverse', 'POST', '/organizations/org_default/accounting/entries/id_1/reverse'];
        yield 'accountingEntries->eventTrails' => ['accountingEntries', 'eventTrails', 'GET', '/organizations/org_default/accounting/entries/event-trails'];
        yield 'accountingEntries->retrieveEventTrail' => ['accountingEntries', 'retrieveEventTrail', 'GET', '/organizations/org_default/accounting/entries/event-trails/id_1'];
        yield 'accountingFiscalYears->list' => ['accountingFiscalYears', 'list', 'GET', '/organizations/org_default/accounting/fiscal-years'];
        yield 'accountingFiscalYears->retrieve' => ['accountingFiscalYears', 'retrieve', 'GET', '/organizations/org_default/accounting/fiscal-years/id_1'];
        yield 'accountingFiscalYears->create' => ['accountingFiscalYears', 'create', 'POST', '/organizations/org_default/accounting/fiscal-years'];
        yield 'accountingFiscalYears->update' => ['accountingFiscalYears', 'update', 'PUT', '/organizations/org_default/accounting/fiscal-years/id_1'];
        yield 'accountingFiscalYears->register' => ['accountingFiscalYears', 'register', 'GET', '/organizations/org_default/accounting/fiscal-years/id_1/register'];
        yield 'accountingFiscalYears->fiscalRegister' => ['accountingFiscalYears', 'fiscalRegister', 'GET', '/organizations/org_default/accounting/fiscal-years/id_1/fiscal-register'];
        yield 'accountingFiscalYears->openingComparison' => ['accountingFiscalYears', 'openingComparison', 'GET', '/organizations/org_default/accounting/fiscal-years/id_1/opening-comparison'];
        yield 'accountingFiscalYears->profitTaxBase' => ['accountingFiscalYears', 'profitTaxBase', 'GET', '/organizations/org_default/accounting/fiscal-years/id_1/profit-tax-base'];
        yield 'accountingFiscalYears->proposeProfitTaxAdjustments' => ['accountingFiscalYears', 'proposeProfitTaxAdjustments', 'POST', '/organizations/org_default/accounting/fiscal-years/id_1/propose-profit-tax-adjustments'];
        yield 'accountingFiscalYears->statementFacts' => ['accountingFiscalYears', 'statementFacts', 'GET', '/organizations/org_default/accounting/fiscal-years/id_1/statement-facts'];
        yield 'accountingFiscalYears->updateStatementFacts' => ['accountingFiscalYears', 'updateStatementFacts', 'PUT', '/organizations/org_default/accounting/fiscal-years/id_1/statement-facts'];
        yield 'accountingFiscalYears->eventTrails' => ['accountingFiscalYears', 'eventTrails', 'GET', '/organizations/org_default/accounting/fiscal-years/event-trails'];
        yield 'accountingFiscalYears->retrieveEventTrail' => ['accountingFiscalYears', 'retrieveEventTrail', 'GET', '/organizations/org_default/accounting/fiscal-years/event-trails/id_1'];
        yield 'accountingJournals->list' => ['accountingJournals', 'list', 'GET', '/organizations/org_default/accounting/journals'];
        yield 'accountingJournals->retrieve' => ['accountingJournals', 'retrieve', 'GET', '/organizations/org_default/accounting/journals/id_1'];
        yield 'accountingJournals->create' => ['accountingJournals', 'create', 'POST', '/organizations/org_default/accounting/journals'];
        yield 'accountingJournals->update' => ['accountingJournals', 'update', 'PUT', '/organizations/org_default/accounting/journals/id_1'];
        yield 'accountingJournals->delete' => ['accountingJournals', 'delete', 'DELETE', '/organizations/org_default/accounting/journals/id_1'];
        yield 'accountingJournals->eventTrails' => ['accountingJournals', 'eventTrails', 'GET', '/organizations/org_default/accounting/journals/event-trails'];
        yield 'accountingJournals->retrieveEventTrail' => ['accountingJournals', 'retrieveEventTrail', 'GET', '/organizations/org_default/accounting/journals/event-trails/id_1'];
        yield 'accountingOpeningImports->list' => ['accountingOpeningImports', 'list', 'GET', '/organizations/org_default/accounting/fiscal-years/id_1/opening-imports'];
        yield 'accountingOpeningImports->retrieve' => ['accountingOpeningImports', 'retrieve', 'GET', '/organizations/org_default/accounting/fiscal-years/id_1/opening-imports/id_2'];
        yield 'accountingOpeningImports->preview' => ['accountingOpeningImports', 'preview', 'POST', '/organizations/org_default/accounting/fiscal-years/id_1/opening-imports/preview'];
        yield 'accountingOpeningImports->create' => ['accountingOpeningImports', 'create', 'POST', '/organizations/org_default/accounting/fiscal-years/id_1/opening-imports'];
        yield 'accountingOpeningImports->download' => ['accountingOpeningImports', 'download', 'GET', '/organizations/org_default/accounting/fiscal-years/id_1/opening-imports/id_2/download'];
        yield 'accountingPeriods->list' => ['accountingPeriods', 'list', 'GET', '/organizations/org_default/accounting/periods'];
        yield 'accountingPeriods->retrieve' => ['accountingPeriods', 'retrieve', 'GET', '/organizations/org_default/accounting/periods/id_1'];
        yield 'accountingPeriods->create' => ['accountingPeriods', 'create', 'POST', '/organizations/org_default/accounting/periods'];
        yield 'accountingPeriods->prepare' => ['accountingPeriods', 'prepare', 'POST', '/organizations/org_default/accounting/periods/id_1/prepare'];
        yield 'accountingPeriods->worklist' => ['accountingPeriods', 'worklist', 'GET', '/organizations/org_default/accounting/periods/id_1/worklist'];
        yield 'accountingPeriods->proposeEntries' => ['accountingPeriods', 'proposeEntries', 'POST', '/organizations/org_default/accounting/periods/id_1/propose-entries'];
        yield 'accountingPeriods->proposeClosingEntries' => ['accountingPeriods', 'proposeClosingEntries', 'POST', '/organizations/org_default/accounting/periods/id_1/propose-closing-entries'];
        yield 'accountingPeriods->postEntries' => ['accountingPeriods', 'postEntries', 'POST', '/organizations/org_default/accounting/periods/id_1/post-entries'];
        yield 'accountingPeriods->checks' => ['accountingPeriods', 'checks', 'GET', '/organizations/org_default/accounting/periods/id_1/checks'];
        yield 'accountingPeriods->close' => ['accountingPeriods', 'close', 'POST', '/organizations/org_default/accounting/periods/id_1/close'];
        yield 'accountingPeriods->reopen' => ['accountingPeriods', 'reopen', 'POST', '/organizations/org_default/accounting/periods/id_1/reopen'];
        yield 'accountingPeriods->trialBalance' => ['accountingPeriods', 'trialBalance', 'GET', '/organizations/org_default/accounting/periods/id_1/trial-balance'];
        yield 'accountingPeriods->register' => ['accountingPeriods', 'register', 'GET', '/organizations/org_default/accounting/periods/id_1/register'];
        yield 'accountingPeriods->fiscalRegister' => ['accountingPeriods', 'fiscalRegister', 'GET', '/organizations/org_default/accounting/periods/id_1/fiscal-register'];
        yield 'accountingPeriods->eventTrails' => ['accountingPeriods', 'eventTrails', 'GET', '/organizations/org_default/accounting/periods/event-trails'];
        yield 'accountingPeriods->retrieveEventTrail' => ['accountingPeriods', 'retrieveEventTrail', 'GET', '/organizations/org_default/accounting/periods/event-trails/id_1'];
        yield 'accountingPostingRules->list' => ['accountingPostingRules', 'list', 'GET', '/organizations/org_default/accounting/posting-rules'];
        yield 'accountingPostingRules->create' => ['accountingPostingRules', 'create', 'POST', '/organizations/org_default/accounting/posting-rules'];
        yield 'accountingPostingRules->delete' => ['accountingPostingRules', 'delete', 'DELETE', '/organizations/org_default/accounting/posting-rules/id_1'];
        yield 'accountingPostingRules->eventTrails' => ['accountingPostingRules', 'eventTrails', 'GET', '/organizations/org_default/accounting/posting-rules/event-trails'];
        yield 'accountingPostingRules->retrieveEventTrail' => ['accountingPostingRules', 'retrieveEventTrail', 'GET', '/organizations/org_default/accounting/posting-rules/event-trails/id_1'];
        yield 'accountingProfitTaxAdjustments->list' => ['accountingProfitTaxAdjustments', 'list', 'GET', '/organizations/org_default/accounting/profit-tax-adjustments'];
        yield 'accountingProfitTaxAdjustments->retrieve' => ['accountingProfitTaxAdjustments', 'retrieve', 'GET', '/organizations/org_default/accounting/profit-tax-adjustments/id_1'];
        yield 'accountingProfitTaxAdjustments->create' => ['accountingProfitTaxAdjustments', 'create', 'POST', '/organizations/org_default/accounting/profit-tax-adjustments'];
        yield 'accountingProfitTaxAdjustments->update' => ['accountingProfitTaxAdjustments', 'update', 'PUT', '/organizations/org_default/accounting/profit-tax-adjustments/id_1'];
        yield 'accountingProfitTaxAdjustments->delete' => ['accountingProfitTaxAdjustments', 'delete', 'DELETE', '/organizations/org_default/accounting/profit-tax-adjustments/id_1'];
        yield 'accountingProfitTaxAdjustments->approve' => ['accountingProfitTaxAdjustments', 'approve', 'POST', '/organizations/org_default/accounting/profit-tax-adjustments/id_1/approve'];
        yield 'accountingProfitTaxAdjustments->dismiss' => ['accountingProfitTaxAdjustments', 'dismiss', 'POST', '/organizations/org_default/accounting/profit-tax-adjustments/id_1/dismiss'];
        yield 'accountingProfitTaxAdjustments->eventTrails' => ['accountingProfitTaxAdjustments', 'eventTrails', 'GET', '/organizations/org_default/accounting/profit-tax-adjustments/event-trails'];
        yield 'accountingProfitTaxAdjustments->retrieveEventTrail' => ['accountingProfitTaxAdjustments', 'retrieveEventTrail', 'GET', '/organizations/org_default/accounting/profit-tax-adjustments/event-trails/id_1'];
        yield 'accountingProfitTaxCarryforwards->list' => ['accountingProfitTaxCarryforwards', 'list', 'GET', '/organizations/org_default/accounting/profit-tax-carryforwards'];
        yield 'accountingProfitTaxCarryforwards->retrieve' => ['accountingProfitTaxCarryforwards', 'retrieve', 'GET', '/organizations/org_default/accounting/profit-tax-carryforwards/id_1'];
        yield 'accountingProfitTaxCarryforwards->create' => ['accountingProfitTaxCarryforwards', 'create', 'POST', '/organizations/org_default/accounting/profit-tax-carryforwards'];
        yield 'accountingProfitTaxCarryforwards->update' => ['accountingProfitTaxCarryforwards', 'update', 'PUT', '/organizations/org_default/accounting/profit-tax-carryforwards/id_1'];
        yield 'accountingProfitTaxCarryforwards->delete' => ['accountingProfitTaxCarryforwards', 'delete', 'DELETE', '/organizations/org_default/accounting/profit-tax-carryforwards/id_1'];
        yield 'accountingProfitTaxCarryforwards->eventTrails' => ['accountingProfitTaxCarryforwards', 'eventTrails', 'GET', '/organizations/org_default/accounting/profit-tax-carryforwards/event-trails'];
        yield 'accountingProfitTaxCarryforwards->retrieveEventTrail' => ['accountingProfitTaxCarryforwards', 'retrieveEventTrail', 'GET', '/organizations/org_default/accounting/profit-tax-carryforwards/event-trails/id_1'];
        yield 'accountingSpreads->list' => ['accountingSpreads', 'list', 'GET', '/organizations/org_default/accounting/spreads'];
        yield 'accountingSpreads->retrieve' => ['accountingSpreads', 'retrieve', 'GET', '/organizations/org_default/accounting/spreads/id_1'];
        yield 'accountingSpreads->create' => ['accountingSpreads', 'create', 'POST', '/organizations/org_default/accounting/spreads'];
        yield 'accountingSpreads->update' => ['accountingSpreads', 'update', 'PUT', '/organizations/org_default/accounting/spreads/id_1'];
        yield 'accountingSpreads->delete' => ['accountingSpreads', 'delete', 'DELETE', '/organizations/org_default/accounting/spreads/id_1'];
        yield 'accountingSpreads->eventTrails' => ['accountingSpreads', 'eventTrails', 'GET', '/organizations/org_default/accounting/spreads/event-trails'];
        yield 'accountingSpreads->retrieveEventTrail' => ['accountingSpreads', 'retrieveEventTrail', 'GET', '/organizations/org_default/accounting/spreads/event-trails/id_1'];
        yield 'assets->list' => ['assets', 'list', 'GET', '/organizations/org_default/assets'];
        yield 'assets->retrieve' => ['assets', 'retrieve', 'GET', '/organizations/org_default/assets/id_1'];
        yield 'assets->create' => ['assets', 'create', 'POST', '/organizations/org_default/assets'];
        yield 'assets->update' => ['assets', 'update', 'PUT', '/organizations/org_default/assets/id_1'];
        yield 'assets->delete' => ['assets', 'delete', 'DELETE', '/organizations/org_default/assets/id_1'];
        yield 'assets->purposes' => ['assets', 'purposes', 'GET', '/organizations/org_default/assets/id_1/purposes'];
        yield 'assets->createPurpose' => ['assets', 'createPurpose', 'POST', '/organizations/org_default/assets/id_1/purposes'];
        yield 'assets->eventTrails' => ['assets', 'eventTrails', 'GET', '/organizations/org_default/assets/event-trails'];
        yield 'assets->retrieveEventTrail' => ['assets', 'retrieveEventTrail', 'GET', '/organizations/org_default/assets/event-trails/id_1'];
        yield 'assets->restore' => ['assets', 'restore', 'POST', '/organizations/org_default/assets/restore/id_1'];
        yield 'assetCounts->list' => ['assetCounts', 'list', 'GET', '/organizations/org_default/assets/counts'];
        yield 'assetCounts->retrieve' => ['assetCounts', 'retrieve', 'GET', '/organizations/org_default/assets/counts/id_1'];
        yield 'assetCounts->create' => ['assetCounts', 'create', 'POST', '/organizations/org_default/assets/counts'];
        yield 'assetCounts->update' => ['assetCounts', 'update', 'PUT', '/organizations/org_default/assets/counts/id_1'];
        yield 'assetCounts->delete' => ['assetCounts', 'delete', 'DELETE', '/organizations/org_default/assets/counts/id_1'];
        yield 'assetCounts->approve' => ['assetCounts', 'approve', 'POST', '/organizations/org_default/assets/counts/id_1/approve'];
        yield 'assetCounts->shortageVat' => ['assetCounts', 'shortageVat', 'GET', '/organizations/org_default/assets/counts/id_1/shortage-vat'];
        yield 'assetCounts->eventTrails' => ['assetCounts', 'eventTrails', 'GET', '/organizations/org_default/assets/counts/event-trails'];
        yield 'assetCounts->retrieveEventTrail' => ['assetCounts', 'retrieveEventTrail', 'GET', '/organizations/org_default/assets/counts/event-trails/id_1'];
        yield 'assetCounts->download' => ['assetCounts', 'download', 'GET', '/organizations/org_default/assets/counts/id_1/download'];
        yield 'assetMovements->list' => ['assetMovements', 'list', 'GET', '/organizations/org_default/assets/movements'];
        yield 'assetMovements->retrieve' => ['assetMovements', 'retrieve', 'GET', '/organizations/org_default/assets/movements/id_1'];
        yield 'assetMovements->create' => ['assetMovements', 'create', 'POST', '/organizations/org_default/assets/movements'];
        yield 'assetMovements->delete' => ['assetMovements', 'delete', 'DELETE', '/organizations/org_default/assets/movements/id_1'];
        yield 'assetMovements->pending' => ['assetMovements', 'pending', 'GET', '/organizations/org_default/assets/movements/pending'];
        yield 'assetMovements->createFromDocuments' => ['assetMovements', 'createFromDocuments', 'POST', '/organizations/org_default/assets/movements/from-documents'];
        yield 'assetMovements->acknowledge' => ['assetMovements', 'acknowledge', 'POST', '/organizations/org_default/assets/movements/id_1/acknowledge'];
        yield 'assetMovements->eventTrails' => ['assetMovements', 'eventTrails', 'GET', '/organizations/org_default/assets/movements/event-trails'];
        yield 'assetMovements->retrieveEventTrail' => ['assetMovements', 'retrieveEventTrail', 'GET', '/organizations/org_default/assets/movements/event-trails/id_1'];
        yield 'assetMovements->download' => ['assetMovements', 'download', 'GET', '/organizations/org_default/assets/movements/id_1/download'];
        yield 'assetPlaces->list' => ['assetPlaces', 'list', 'GET', '/organizations/org_default/assets/places'];
        yield 'assetPlaces->retrieve' => ['assetPlaces', 'retrieve', 'GET', '/organizations/org_default/assets/places/id_1'];
        yield 'assetPlaces->create' => ['assetPlaces', 'create', 'POST', '/organizations/org_default/assets/places'];
        yield 'assetPlaces->update' => ['assetPlaces', 'update', 'PUT', '/organizations/org_default/assets/places/id_1'];
        yield 'assetPlaces->delete' => ['assetPlaces', 'delete', 'DELETE', '/organizations/org_default/assets/places/id_1'];
        yield 'assetPlaces->eventTrails' => ['assetPlaces', 'eventTrails', 'GET', '/organizations/org_default/assets/places/event-trails'];
        yield 'assetPlaces->retrieveEventTrail' => ['assetPlaces', 'retrieveEventTrail', 'GET', '/organizations/org_default/assets/places/event-trails/id_1'];
        yield 'assetPlaces->restore' => ['assetPlaces', 'restore', 'POST', '/organizations/org_default/assets/places/restore/id_1'];
        yield 'assetTypes->list' => ['assetTypes', 'list', 'GET', '/organizations/org_default/assets/types'];
        yield 'assetTypes->retrieve' => ['assetTypes', 'retrieve', 'GET', '/organizations/org_default/assets/types/id_1'];
        yield 'assetTypes->create' => ['assetTypes', 'create', 'POST', '/organizations/org_default/assets/types'];
        yield 'assetTypes->update' => ['assetTypes', 'update', 'PUT', '/organizations/org_default/assets/types/id_1'];
        yield 'assetTypes->delete' => ['assetTypes', 'delete', 'DELETE', '/organizations/org_default/assets/types/id_1'];
        yield 'assetTypes->eventTrails' => ['assetTypes', 'eventTrails', 'GET', '/organizations/org_default/assets/types/event-trails'];
        yield 'assetTypes->retrieveEventTrail' => ['assetTypes', 'retrieveEventTrail', 'GET', '/organizations/org_default/assets/types/event-trails/id_1'];
        yield 'assetTypes->restore' => ['assetTypes', 'restore', 'POST', '/organizations/org_default/assets/types/restore/id_1'];
        yield 'cashRegisters->list' => ['cashRegisters', 'list', 'GET', '/organizations/org_default/cash-registers'];
        yield 'cashRegisters->retrieve' => ['cashRegisters', 'retrieve', 'GET', '/organizations/org_default/cash-registers/id_1'];
        yield 'cashRegisters->create' => ['cashRegisters', 'create', 'POST', '/organizations/org_default/cash-registers'];
        yield 'cashRegisters->update' => ['cashRegisters', 'update', 'PUT', '/organizations/org_default/cash-registers/id_1'];
        yield 'cashRegisters->delete' => ['cashRegisters', 'delete', 'DELETE', '/organizations/org_default/cash-registers/id_1'];
        yield 'cashRegisters->eventTrails' => ['cashRegisters', 'eventTrails', 'GET', '/organizations/org_default/cash-registers/event-trails'];
        yield 'cashRegisters->retrieveEventTrail' => ['cashRegisters', 'retrieveEventTrail', 'GET', '/organizations/org_default/cash-registers/event-trails/id_1'];
        yield 'cashRegisters->restore' => ['cashRegisters', 'restore', 'POST', '/organizations/org_default/cash-registers/restore/id_1'];
        yield 'cashRegisterZReports->list' => ['cashRegisterZReports', 'list', 'GET', '/organizations/org_default/cash-registers/z-reports'];
        yield 'cashRegisterZReports->retrieve' => ['cashRegisterZReports', 'retrieve', 'GET', '/organizations/org_default/cash-registers/z-reports/id_1'];
        yield 'cashRegisterZReports->create' => ['cashRegisterZReports', 'create', 'POST', '/organizations/org_default/cash-registers/z-reports'];
        yield 'cashRegisterZReports->update' => ['cashRegisterZReports', 'update', 'PUT', '/organizations/org_default/cash-registers/z-reports/id_1'];
        yield 'cashRegisterZReports->delete' => ['cashRegisterZReports', 'delete', 'DELETE', '/organizations/org_default/cash-registers/z-reports/id_1'];
        yield 'cashRegisterZReports->eventTrails' => ['cashRegisterZReports', 'eventTrails', 'GET', '/organizations/org_default/cash-registers/z-reports/event-trails'];
        yield 'cashRegisterZReports->retrieveEventTrail' => ['cashRegisterZReports', 'retrieveEventTrail', 'GET', '/organizations/org_default/cash-registers/z-reports/event-trails/id_1'];
        yield 'cashRegisterZReports->download' => ['cashRegisterZReports', 'download', 'GET', '/organizations/org_default/cash-registers/z-reports/id_1/download'];
        yield 'cashRegisterZReports->restore' => ['cashRegisterZReports', 'restore', 'POST', '/organizations/org_default/cash-registers/z-reports/restore/id_1'];
        yield 'engagementEmails->list' => ['engagementEmails', 'list', 'GET', '/organizations/org_default/engagement/emails'];
        yield 'engagementEmails->retrieve' => ['engagementEmails', 'retrieve', 'GET', '/organizations/org_default/engagement/emails/id_1'];
        yield 'engagementEmails->create' => ['engagementEmails', 'create', 'POST', '/organizations/org_default/engagement/emails'];
        yield 'engagementEmails->update' => ['engagementEmails', 'update', 'PUT', '/organizations/org_default/engagement/emails/id_1'];
        yield 'engagementEmails->delete' => ['engagementEmails', 'delete', 'DELETE', '/organizations/org_default/engagement/emails/id_1'];
        yield 'engagementEmails->preview' => ['engagementEmails', 'preview', 'POST', '/organizations/org_default/engagement/emails/preview'];
        yield 'engagementEmails->send' => ['engagementEmails', 'send', 'POST', '/organizations/org_default/engagement/emails/id_1/send'];
        yield 'engagementEmails->cancel' => ['engagementEmails', 'cancel', 'POST', '/organizations/org_default/engagement/emails/id_1/cancel'];
        yield 'engagementEmails->testSend' => ['engagementEmails', 'testSend', 'POST', '/organizations/org_default/engagement/emails/id_1/test-send'];
        yield 'engagementEmails->recipients' => ['engagementEmails', 'recipients', 'GET', '/organizations/org_default/engagement/emails/id_1/recipients'];
        yield 'engagementEmails->eventTrails' => ['engagementEmails', 'eventTrails', 'GET', '/organizations/org_default/engagement/emails/event-trails'];
        yield 'engagementEmails->retrieveEventTrail' => ['engagementEmails', 'retrieveEventTrail', 'GET', '/organizations/org_default/engagement/emails/event-trails/id_1'];
        yield 'engagementEmails->restore' => ['engagementEmails', 'restore', 'POST', '/organizations/org_default/engagement/emails/restore/id_1'];
        yield 'engagementLists->list' => ['engagementLists', 'list', 'GET', '/organizations/org_default/engagement/lists'];
        yield 'engagementLists->retrieve' => ['engagementLists', 'retrieve', 'GET', '/organizations/org_default/engagement/lists/id_1'];
        yield 'engagementLists->create' => ['engagementLists', 'create', 'POST', '/organizations/org_default/engagement/lists'];
        yield 'engagementLists->update' => ['engagementLists', 'update', 'PUT', '/organizations/org_default/engagement/lists/id_1'];
        yield 'engagementLists->delete' => ['engagementLists', 'delete', 'DELETE', '/organizations/org_default/engagement/lists/id_1'];
        yield 'engagementLists->preview' => ['engagementLists', 'preview', 'POST', '/organizations/org_default/engagement/lists/preview'];
        yield 'engagementLists->eventTrails' => ['engagementLists', 'eventTrails', 'GET', '/organizations/org_default/engagement/lists/event-trails'];
        yield 'engagementLists->retrieveEventTrail' => ['engagementLists', 'retrieveEventTrail', 'GET', '/organizations/org_default/engagement/lists/event-trails/id_1'];
        yield 'engagementLists->restore' => ['engagementLists', 'restore', 'POST', '/organizations/org_default/engagement/lists/restore/id_1'];
        yield 'engagementOptOuts->list' => ['engagementOptOuts', 'list', 'GET', '/organizations/org_default/engagement/opt-outs'];
        yield 'engagementOptOuts->create' => ['engagementOptOuts', 'create', 'POST', '/organizations/org_default/engagement/opt-outs'];
        yield 'engagementOptOuts->delete' => ['engagementOptOuts', 'delete', 'DELETE', '/organizations/org_default/engagement/opt-outs/id_1'];
        yield 'engagementOptOuts->eventTrails' => ['engagementOptOuts', 'eventTrails', 'GET', '/organizations/org_default/engagement/opt-outs/event-trails'];
        yield 'engagementOptOuts->retrieveEventTrail' => ['engagementOptOuts', 'retrieveEventTrail', 'GET', '/organizations/org_default/engagement/opt-outs/event-trails/id_1'];
        yield 'engagementSequences->list' => ['engagementSequences', 'list', 'GET', '/organizations/org_default/engagement/sequences'];
        yield 'engagementSequences->retrieve' => ['engagementSequences', 'retrieve', 'GET', '/organizations/org_default/engagement/sequences/id_1'];
        yield 'engagementSequences->create' => ['engagementSequences', 'create', 'POST', '/organizations/org_default/engagement/sequences'];
        yield 'engagementSequences->update' => ['engagementSequences', 'update', 'PUT', '/organizations/org_default/engagement/sequences/id_1'];
        yield 'engagementSequences->delete' => ['engagementSequences', 'delete', 'DELETE', '/organizations/org_default/engagement/sequences/id_1'];
        yield 'engagementSequences->enrollments' => ['engagementSequences', 'enrollments', 'GET', '/organizations/org_default/engagement/sequences/id_1/enrollments'];
        yield 'engagementSequences->eventTrails' => ['engagementSequences', 'eventTrails', 'GET', '/organizations/org_default/engagement/sequences/event-trails'];
        yield 'engagementSequences->retrieveEventTrail' => ['engagementSequences', 'retrieveEventTrail', 'GET', '/organizations/org_default/engagement/sequences/event-trails/id_1'];
        yield 'engagementSequences->restore' => ['engagementSequences', 'restore', 'POST', '/organizations/org_default/engagement/sequences/restore/id_1'];
        yield 'messageDeliveries->list' => ['messageDeliveries', 'list', 'GET', '/organizations/org_default/message-deliveries'];
        yield 'messageSuppressions->list' => ['messageSuppressions', 'list', 'GET', '/organizations/org_default/message-suppressions'];
        yield 'messageSuppressions->delete' => ['messageSuppressions', 'delete', 'DELETE', '/organizations/org_default/message-suppressions/id_1'];
        yield 'reports->bulk' => ['reports', 'bulk', 'POST', '/organizations/org_default/reports/bulk'];
        yield 'tasks->link' => ['tasks', 'link', 'POST', '/organizations/org_default/tasks/id_1/link'];
        yield 'tasks->unlink' => ['tasks', 'unlink', 'POST', '/organizations/org_default/tasks/id_1/unlink'];
        yield 'tasks->snooze' => ['tasks', 'snooze', 'POST', '/organizations/org_default/tasks/id_1/snooze'];
        yield 'tasks->unsnooze' => ['tasks', 'unsnooze', 'DELETE', '/organizations/org_default/tasks/id_1/snooze'];
        yield 'tasks->addTag' => ['tasks', 'addTag', 'PUT', '/organizations/org_default/tasks/id_1/tag/id_2'];
        yield 'tasks->removeTag' => ['tasks', 'removeTag', 'DELETE', '/organizations/org_default/tasks/id_1/tag/id_2'];
        yield 'misc->determineTaxTreatment' => ['misc', 'determineTaxTreatment', 'GET', '/organizations/org_default/misc/determine-tax-treatment'];
        yield 'misc->determineBank' => ['misc', 'determineBank', 'GET', '/organizations/org_default/misc/determine-bank'];
        yield 'misc->createUploadLink' => ['misc', 'createUploadLink', 'POST', '/organizations/org_default/misc/upload-links'];
        yield 'misc->testSms' => ['misc', 'testSms', 'POST', '/organizations/org_default/misc/test-sms'];
    }

    /** @return iterable<string, array{string, string, string, string}> */
    public static function portalEndpoints(): iterable
    {
        yield 'reports->summary' => ['reports', 'summary', 'GET', '/user-client-portal/organizations/org_default/reports/summary'];
        yield 'engagement->receivedEmails' => ['engagement', 'receivedEmails', 'GET', '/user-client-portal/organizations/org_default/engagement/received-emails'];
        yield 'engagement->preferences' => ['engagement', 'preferences', 'GET', '/user-client-portal/organizations/org_default/engagement/preferences'];
        yield 'engagement->updatePreferences' => ['engagement', 'updatePreferences', 'PUT', '/user-client-portal/organizations/org_default/engagement/preferences'];
    }

    #[DataProvider('organizationEndpoints')]
    public function testAnOrganizationMethodCallsItsEndpoint(string $accessor, string $method, string $verb, string $path): void
    {
        $http = new MockHttpClient();
        $client = new EnlivyClient(['api_key' => '1|test_token', 'organization_id' => 'org_default', 'http_client' => $http]);

        $this->assertCallReaches($client, $http, $accessor, $method, $verb, $path);
    }

    #[DataProvider('portalEndpoints')]
    public function testAPortalMethodCallsItsEndpoint(string $accessor, string $method, string $verb, string $path): void
    {
        $http = new MockHttpClient();
        $portal = new EnlivyPortalClient(['portal_token' => 'portal_tok', 'organization_id' => 'org_default', 'http_client' => $http]);

        $this->assertCallReaches($portal, $http, $accessor, $method, $verb, $path);
    }

    private function assertCallReaches(EnlivyClient|EnlivyPortalClient $client, MockHttpClient $http, string $accessor, string $method, string $verb, string $path): void
    {
        $service = $client->{$accessor};
        $arguments = [];

        foreach ((new \ReflectionMethod($service, $method))->getParameters() as $position => $parameter) {
            if ($parameter->getName() === 'opts') {
                break;
            }

            $arguments[] = $parameter->getName() === 'params' ? [] : 'id_' . ($position + 1);
        }

        $service->{$method}(...$arguments);

        $request = $http->getLastRequest();
        $this->assertSame($verb, $request['method']);
        $this->assertSame($path, parse_url($request['url'], PHP_URL_PATH));
    }
}
