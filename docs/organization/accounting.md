# Accounting

Keep an organization's books: fiscal years, accounts, journals, entries, months prepared and closed,
and the documents an accountant prints from them. Enlivy proposes entries from the documents it holds;
a person posts them, and only the named accountant closes a month.

Reading the books and keeping them as files needs no pack. Every other write needs the Accounting pack,
sold to organizations in Romania: without it the answer is `402` `tenant_feature_required`, see [Errors](../errors.md).

## Services

| Service | What it holds |
|---------|---------------|
| `accountingFiscalYears` | The years, their method and chart, the registers, the profit tax base, the figures stated for the annual statements |
| `accountingAccounts` | The country's chart, read only, and your own analytic accounts under it |
| `accountingJournals` | Sales, purchases, bank, cash, payroll, general, opening, closing |
| `accountingPostingRules` | The account a bank account, a cost type or a customer or supplier is posted to |
| `accountants` | Who answers for the books and closes the months |
| `accountingPeriods` | One month: prepare, post, check, close, reopen |
| `accountingEntries` | The entries and their lines |
| `accountingOpeningImports` | Opening balances read from another program's trial balance |
| `accountingAssets`, `accountingAssetCosts` | The books' register of fixed assets, low-value items and goods for resale |
| `accountingSpreads` | Prepaid expenses and deferred income, released month by month |
| `accountingProfitTaxAdjustments`, `accountingProfitTaxCarryforwards` | The fiscal register and what a year leaves for later ones |
| `accountingBooks` | The documents of the books, read for a span of days |
| `accountingBookFiles` | The same documents as files, kept or temporary, and their signed copies |

## Setting Up the Books

```php
<?php

use Enlivy\EnlivyClient;
use Enlivy\Enums\Accounting\PostingRoles;
use Enlivy\Enums\Accounting\PostingRuleSubjects;

$client = new EnlivyClient([
    'api_key' => '1|your_token',
    'organization_id' => 'org_xxx',
]);

// The first year is opened by its first day, once the organization states its legal form.
// Each later one follows it.
// The method, the chart and the reversal method come from what the country allows the legal form.
$year = $client->accountingFiscalYears->create([
    'start_date' => '2027-01-01',
]);

// Your own account under one of the chart
$account = $client->accountingAccounts->create([
    'parent_organization_accounting_account_id' => 'org_acct_xxx',
    'code' => '628.01',
    'name_lang_map' => ['en' => 'Hosting', 'ro' => 'Găzduire web'],
]);

// Where a supplier's bills are posted
$client->accountingPostingRules->create([
    'subject_type' => PostingRuleSubjects::USER->value,
    'subject_id' => 'org_user_xxx',
    'role' => PostingRoles::EXPENSE->value,
    'organization_accounting_account_id' => $account->id,
]);

// Who closes the months. Only the organization's owner may name themself.
$client->accountants->create([
    'user_id' => 'user_xxx',
    'professional_body' => 'ceccar', // one of the country's, which frontend->all() lists, or other, or none
    'professional_number' => '12345',
    'effective_from' => '2027-01-01',
]);
```

## A Month

Prepare, post, prepare again, post, close:

```php
<?php

$month = $client->accountingPeriods->create(['date' => '2027-01-15']); // the month that day falls in

// Propose the entries of the month's documents. Bounded: repeat while something remains.
do {
    $worklist = $client->accountingPeriods->prepare($month->id);
} while ($worklist->entries->remaining > 0);

echo $worklist->next_step; // Accounting\PeriodNextSteps, e.g. fix_skipped, post_entries, close

// What was skipped, and what to do about each reason
foreach ($worklist->skipped as $skip) {
    echo "{$skip['count']}: {$skip['message']}\n";
}

do {
    $posted = $client->accountingPeriods->postEntries($month->id);
} while ($posted->remaining > 0);

// Once the documents are posted, prepare() proposes the closings
$client->accountingPeriods->prepare($month->id);
$client->accountingPeriods->postEntries($month->id);

// When next_step is confirm_returns, write the month's tax returns first

$checks = $client->accountingPeriods->checks($month->id); // reported, never blocking
$client->accountingPeriods->close($month->id);            // as the named accountant
```

`worklist()` answers what `prepare()` does and writes nothing. `postEntries()`, `proposeEntries()` and
`proposeClosingEntries()` are the same steps one at a time.

Closing numbers the posted entries and signs them. It is refused with `409` `ledger_refused` while an entry is only proposed
or an earlier month is open. The latest closed month opens again with
`reopen($id, ['reason' => '…'])`, by the accountant alone.

## Entries

An entry balances: its debit equals its credit. It is `proposed` until it is posted.

```php
<?php

use Enlivy\Enums\Accounting\DocumentKinds;
use Enlivy\Enums\Accounting\EntrySides;
use Enlivy\Util\RequestOptions;

$entry = $client->accountingEntries->create([
    'organization_accounting_journal_id' => 'org_acctjrn_xxx',
    'entry_date' => '2027-01-31',
    'document_kind' => DocumentKinds::ACCOUNTING_NOTE->value,
    'document_number' => '14',
    'document_date' => '2027-01-31',
    'description' => 'Rent accrued for January',
    'lines' => [
        ['organization_accounting_account_id' => 'org_acct_rent', 'side' => EntrySides::DEBIT->value, 'amount' => '500.00'],
        [
            'organization_accounting_account_id' => 'org_acct_suppliers',
            'side' => EntrySides::CREDIT->value,
            'amount' => '500.00',
            'partner_organization_user_id' => 'org_user_xxx', // required on a customer or supplier account
        ],
    ],
], new RequestOptions(idempotencyKey: 'rent-2027-01'));

$client->accountingEntries->post($entry->id);
$client->accountingEntries->unpost($entry->id); // while its month is open

// After the month closed, a mistake is reversed by a new entry
$reversal = $client->accountingEntries->reverse($entry->id, [
    'reason' => 'Posted twice',
    'entry_date' => '2027-02-05', // a day of an open month; left out it is the entry's own, refused once that month closed
]);
```

The lines sent on `update()` replace the entry's.

A document whose entry is posted or whose month is closed refuses the changes its entry was made from,
with `409` `record_in_books`. Read it before trying with the include `books` on one invoice, receipt,
payslip or bank transaction:

```php
<?php

$invoice = $client->invoices->retrieve('org_inv_xxx', ['include' => ['books']]);
```

## Taking Over from Another Program

Send the other program's trial balance (CSV, TXT or XLSX) to an upload link, preview it, then import it:

```php
<?php

$link = $client->misc->createUploadLink(['model' => 'accounting_opening_import', 'extension' => 'csv']);
// send the file to $link->url with $link->method, then name it by $link->file_name

$body = [
    'source_file_name' => $link->file_name,
    'balance_date' => '2026-12-31',
    'mapping' => [
        'header_row' => 1,
        'delimiter' => ';',
        'decimal_separator' => ',',
        'columns' => ['code' => 1, 'name' => 2, 'balance_debit' => 7, 'balance_credit' => 8],
    ],
];

$preview = $client->accountingOpeningImports->preview('org_acctfy_xxx', $body); // writes nothing

if ($preview->is_ready) {
    $import = $client->accountingOpeningImports->create('org_acctfy_xxx', $body + ['preview_hash' => $preview->preview_hash]);
}
```

The preview suggests a mapping (`suggested_mapping`). A row the chart does not hold needs its account, its partner or its currency amount stated under
`mapping.accounts`, `mapping.partners` or `mapping.currencies`, by its code in the file.

## Documents of the Books

Each read takes a span of days. A span that holds a day of an open month is a draft.

```php
<?php

$balance = $client->accountingBooks->trialBalance(['date_from' => '2027-01-01', 'date_to' => '2027-01-31']);
$owed = $client->accountingBooks->partnerBalances(['on' => '2027-01-31', 'control_of' => 'customers', 'only_open' => true]);
$statement = $client->accountingBooks->partnerStatement([
    'organization_user_id' => 'org_user_xxx',
    'date_from' => '2027-01-01',
    'date_to' => '2027-01-31',
]);
```

Also `journal()`, `generalLedger()`, `accountStatement()`, `moneyJournal()`, `inventoryRegister()`,
`financialStatements()`, `goodsCard()` and `goodsBalance()`. A long document answers `next_cursor`: send it
back as `cursor` for the next part.

### As a File

```php
<?php

use Enlivy\Enums\Accounting\BookDocumentKinds;
use Enlivy\Enums\Accounting\BookFileFormats;
use Enlivy\Enums\Accounting\BookFileRetentions;

$file = $client->accountingBookFiles->create([
    'book_document_kind' => BookDocumentKinds::TRIAL_BALANCE->value,
    'parameters' => ['date_from' => '2027-01-01', 'date_to' => '2027-01-31'],
    'format' => BookFileFormats::PDF->value,
    'retention' => BookFileRetentions::TEMPORARY->value, // or kept, over closed months only
]);

// Rendered in the background: read it until its status is completed
$file = $client->accountingBookFiles->retrieve($file->id);
$pdf = $client->accountingBookFiles->download($file->id);
```

`createSignedCopy()` keeps the signed PDF of a book in its place. Deleting a kept book takes a
`deletion_reason`.

## The Year

```php
<?php

$client->accountingFiscalYears->proposeProfitTaxAdjustments('org_acctfy_xxx');
$client->accountingProfitTaxAdjustments->approve('org_accttaxadj_xxx');
$client->accountingProfitTaxAdjustments->dismiss('org_accttaxadj_yyy', ['dismissal_reason' => 'Counted by hand in another row']);

$base = $client->accountingFiscalYears->profitTaxBase('org_acctfy_xxx', ['on' => '2027-12-31']);

// Figures of the annual statements only a person can state
$client->accountingFiscalYears->updateStatementFacts('org_acctfy_xxx', [
    'facts' => [
        ['statement_row' => 'F30_020', 'statement_column' => 'current', 'value' => 12], // employees at the year's end
    ],
]);
```

Books kept in single entry read `register()` and `fiscalRegister()`, on a year or on a month, in place of a
trial balance.

## Refusals

| Status | Code | What to do |
|--------|------|------------|
| `409` | `ledger_refused` | `getFacts()['reason']` is an `Accounting\LedgerRefusalReasons`; `frontend->all()` serves each reason's way forward |
| `409` | `record_in_books` | `reason`, `locked_fields` and `way_forward` say what locks the record and what frees it |
| `402` | `tenant_feature_required` | the write needs the Accounting pack |

## Related

- [Assets](assets.md): the things the register holds, and goods for resale
- [Cash Registers](cash-registers.md): a shop's Z reports
- [Taxes](taxes.md#return-files): writing, checking and keeping tax returns
- [Event Trails](event-trails.md): who changed what in the books
