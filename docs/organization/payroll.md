# Payroll: Employment, Working Time, Payslips

Three resources make up the payroll lane:

- **Employment**: the engagement itself: who, under what contract, in which jurisdiction, on what pay period.
- **Working time**: **terms** (the contracted norm) and **days** (what was actually worked or missed).
- **Payslips**: the **lines** of a slip and its totals.

An employment is the anchor: working-time terms, working-time days and payslips all hang off `organization_employment_id`.

## Employment

```php
use Enlivy\Enums\Employment\FactSources;
use Enlivy\Enums\Employment\PayPeriods;
use Enlivy\Enums\Employment\Types;

$employment = $client->employments->create([
    'organization_user_id' => 'org_user_xxx',
    'organization_contract_id' => 'org_cont_xxx',
    'type' => Types::PERMANENT->value,
    'jurisdiction_code' => 'RO',
    'timezone' => 'Europe/Bucharest',
    'workweek_start' => 'monday 00:00', // the day and the hour the week starts
    'job_title' => 'Backend Engineer',
    'start_date' => '2026-09-01',
    'start_date_source' => FactSources::CONTRACT->value, // required with start_date
    'pay_period' => PayPeriods::MONTHLY->value,
]);
```

| Field | Notes |
|-------|-------|
| `organization_user_id` | The person employed |
| `organization_contract_id` | Optional link to the signed contract |
| `type` | `Employment\Types` |
| `jurisdiction_code`, `jurisdiction_subdivision_iso_3166` | Where the work is governed |
| `timezone`, `workweek_start` | Where the work is done, and when its week starts: a day in English and an hour, `monday 00:00` |
| `contract_number`, `contract_date`, `occupation_code`, `job_title`, `work_site` | Descriptive |
| `start_date`, `end_date`, `end_reason` | The engagement window; `end_reason` is required with `end_date` |
| `start_date_source`, `end_date_source` | How the date is known, required with it: `contract`, `official_registry`, `user_asserted`, `migrated_inferred` or `unknown` |
| `pay_period` | `Employment\PayPeriods` |
| `registry_status`, `registry_reference`, `registry_last_verified_at` | `Employment\RegistryStatuses` and the authority reference |

`lifecycle` is **derived, not stored**: the API computes `scheduled` / `active` / `ended` / `undated`
from the dates on each read. Do not send it.

```php
use Enlivy\Enums\Employment\Types;

$active = $client->employments->list([
    'type' => Types::PERMANENT->value,
    'active_on' => '2026-09-01',
    'include' => 'organization_user,organization_employment_jurisdictions',
]);
```

Two lists go with an employment, and each is written and read under its own name:

| Send on `create()` or `update()` | Read with the include | What it holds |
|----------------------------------|-----------------------|---------------|
| `jurisdictions` | `organization_employment_jurisdictions` | The governing country per `Employment\JurisdictionAxes` (work, payroll, social security, tax), where they differ |
| `agreements` | `organization_employment_agreements` | Opt-outs such as a weekly-hours waiver |

A list you send replaces the one that is there, so send all of it. Leave the key out to keep it.

Employments soft-delete and restore like other org resources:

```php
$client->employments->delete('employment_xxx');
$client->employments->restore('employment_xxx');
```

## Working-time terms

A term is the contracted norm for a window. Terms do not overlap; close one by setting
`effective_to` before opening the next.

```php
use Enlivy\Enums\WorkingTime\TermUnits;

$term = $client->workingTimeTerms->create([
    'organization_employment_id' => 'employment_xxx',
    'effective_from' => '2026-09-01',
    'norm_hours_per_day' => 8,
    'norm_days_per_week' => 5,
    'unit' => TermUnits::HOURS->value,
    'schedule_pattern' => 'Monday to Friday, 09:00 to 18:00', // text of yours, up to 100 characters
]);

// The term in force on a given day
$inForce = $client->workingTimeTerms->list([
    'organization_employment_id' => 'employment_xxx',
    'effective_on' => '2026-09-15',
]);
```

## Working-time days

Days are read as a list or edited a **month at a time**. There is no per-day create or delete:
the month grid is the unit of work.

```php
$days = $client->workingTimeDays->list([
    'organization_employment_id' => 'employment_xxx',
    'date_from' => '2026-09-01',
    'date_to' => '2026-09-30',
    'include' => 'organization_working_time_day_breaks',
]);

$month = $client->workingTimeDays->month([
    'organization_employment_id' => 'employment_xxx',
    'month' => '2026-09',
]);
```

Saving a month writes the days you send and leaves the others as they are:

```php
use Enlivy\Enums\WorkingTime\BreakTypes;
use Enlivy\Enums\WorkingTime\DayDispositions;

$client->workingTimeDays->upsertMonth([
    'organization_employment_id' => 'employment_xxx',
    'month' => '2026-09',
    'days' => [
        [
            'date' => '2026-09-01',
            'disposition' => DayDispositions::WORKED->value,
            'started_at' => '2026-09-01T09:00:00Z',
            'ended_at' => '2026-09-01T18:00:00Z',
            'expected_version' => 3,
            'breaks' => [
                [
                    'type' => BreakTypes::MEAL->value,
                    'started_at' => '2026-09-01T13:00:00Z',
                    'ended_at' => '2026-09-01T14:00:00Z',
                    'is_paid' => false,
                ],
            ],
        ],
        [
            'date' => '2026-09-02',
            'disposition' => DayDispositions::ABSENT->value,
            'absence_reason' => 'annual_leave',
        ],
    ],
]);
```

Each day carries a `version`. Send `expected_version` to make the write conditional on nobody
having changed that day since you read it: a mismatch is a 409 and nothing of the
month is saved. `0` says the day is not there yet.

`worked_hours` is worked out from the two times and the breaks, and `break_minutes` from `breaks`: sending either one
beside the times or the breaks it comes from is a 422. A day with no times takes the `worked_hours` you state, except
where the country's rules ask for the hour work starts and ends. `night_hours`, `overtime_hours` and `weekend_hours` are
never worked out: a day holds what you send.

### Attesting a month

Every day of the month must be stated first; a month with a day missing is a 422. Attestation is a two-party
confirmation, and the two lanes are deliberately different:

```php
use Enlivy\Enums\WorkingTime\AttestationMethods;

// Back office: a second party confirms.
$client->workingTimeDays->attestMonth([
    'organization_employment_id' => 'employment_xxx',
    'month' => '2026-09',
    'attestation_method' => AttestationMethods::SUPERVISOR_APPROVED->value,
]);

// Customer portal: the worker confirms their own month.
$portal->workingTimeDays->attestMonth([
    'organization_employment_id' => 'employment_xxx',
    'month' => '2026-09',
]);
```

The back-office endpoint rejects `worker_confirmed`: only `supervisor_approved`, `period_close`
and `signed_document` are accepted there. The portal endpoint takes no method at all: it always
records `worker_confirmed`, because the caller is the worker. `attestation_status` and
`last_attested_version` then tell you whether a later edit invalidated the confirmation (`voided`).

`absence_reason` is withheld from viewers who may not see it. Check `absence_reason_redacted`
before treating a null reason as "no reason given".

## Payslip lines

Each line carries a code, and the code says what the line is: an earning, a contribution, a tax. Send no
`type` with it.

```php
use Enlivy\Enums\Payslip\LineCodes;

$payslip = $client->payslips->create([
    'organization_sender_user_id' => 'org_user_company_xxx', // who pays
    'organization_receiver_user_id' => 'org_user_xxx',       // who is paid
    'organization_employment_id' => 'employment_xxx',
    'period_start' => '2026-09-01',
    'period_end' => '2026-09-30',
    'status' => 'pending', // pending, approval_required, rejected, approved or paid
    'payment_method' => 'bank_transfer',
    'currency' => 'RON',
    'lines' => [
        ['code' => LineCodes::BASE_SALARY->value, 'amount' => 12000, 'order' => 1],
        ['code' => LineCodes::PENSION_EMPLOYEE->value, 'amount' => 3000, 'order' => 2],
        ['code' => LineCodes::HEALTH_INSURANCE_EMPLOYEE->value, 'amount' => 1200, 'order' => 3],
        ['code' => LineCodes::INCOME_TAX->value, 'amount' => 780, 'order' => 4],
    ],

    // The totals of the slip, as the payroll states them
    'gross_total' => 12000,
    'employee_contributions_total' => 4200,
    'tax_total' => 780,
    'net_total' => 7020,
    'paid_total' => 7020,
]);

// Totals that do not add up are kept, and said here
$warnings = $payslip->lastResponse()?->json['meta']['warnings'] ?? [];

$payslip = $client->payslips->retrieve($payslip->id, [
    'include' => 'lines,organization_employment',
]);

foreach ($payslip->lines->data as $line) {
    echo "{$line->type} {$line->code}: {$line->amount} {$line->currency}\n"; // type: Payslip\LineTypes
}
```

Enlivy keeps the totals you send and works none out: one left out is 0. They are `gross_total`,
`employee_contributions_total`, `tax_relief_total`, `taxable_amount`, `tax_total`, `net_total`,
`post_tax_deductions_total`, `paid_total`, `employer_contributions_total` and `total`. Every amount, a
deduction too, is zero or more.

Which codes apply depends on the employment and the period, so ask rather than hard-code:

```php
$codes = $client->misc->determinePayslipLineCodes([
    'organization_employment_id' => 'employment_xxx',
    'period_end' => '2026-09-30',
]);
```

A slip can be downloaded as a document on both lanes:

```php
$pdf = $client->payslips->download('payslip_xxx');
$pdf = $portal->payslips->download('payslip_xxx');
```

## Exports

Two export types cover the lane. Both take `parameters.month`, and optionally
`parameters.organization_employment_id` to narrow to one person:

```php
use Enlivy\Enums\DataExport\Types;

$client->dataExports->create([
    'type' => Types::WORKING_TIME_TIMESHEET->value,
    'parameters' => ['month' => '2026-09'],
]);

$client->dataExports->create([
    'type' => Types::PAYROLL_HANDOFF->value,
    'parameters' => ['month' => '2026-09', 'profile' => 'generic_csv'],
]);
```

`PAYROLL_HANDOFF` also accepts `parameters.profile`, `generic_csv` or `nexus`, the shape the receiving
payroll system expects. Once `status` is `completed`, `download()` answers a link to the file, good for
one hour:

```php
$link = $client->dataExports->download('org_data_exp_xxx');
$link->url;
$link->expires_at;
```

## Related

- [Organization Users](users.md): the people employments point at
- [Contracts](contracts.md): the signed agreement an employment references
- [Customer Portal](customer-portal.md): the worker-facing month and payslip download
- [Enums](../enums.md): `Employment\*`, `WorkingTime\*`, `Payslip\Line*`
