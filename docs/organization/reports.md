# Reports

Create dynamic reports with custom schemas and fields. Reports are filed by organization users using predefined schema structures. A schema's
`kind` decides what a report covers, who it is for, what it may link to and whether that person acknowledges it.

## Key Concepts

### Report Structure

```
Report Schema (defines structure)
    |
    +-- Schema Fields (define inputs)
    |
Report (instance with filled data)
    +-- report_map (the answers, by field id)
```

### Workflow

1. Create a report schema of a kind, defining the structure
2. Add fields to the schema
3. Users file reports using the schema, filling in the `report_map`
4. The person a report is for acknowledges it, when the schema asks for that

### Kinds

| Kind | Covers a period | Recipient | Acknowledgement (default first) | May link to |
|------|-----------------|-----------|----------------------------------|-------------|
| `daily_log` | no | none | `none` | task |
| `work_report` | yes | required | `optional`, `none`, `required` | invoice, contract, billing schedule, task |
| `meeting_notes` | no | optional | `none`, `optional`, `required` | prospect, contract, proposal, task |
| `acceptance` | no | required | `required` | contract, invoice, proposal |
| `feedback` | no | none | `none` | task |
| `general` | no | optional | `none`, `optional`, `required` | invoice, contract, receipt, proposal, billing schedule, prospect, task |

The values are `Enums\ReportSchema\Kinds` and `Enums\ReportSchema\Requirements`. A schema whose
acknowledgement is `required` always needs a recipient. `$client->frontend->all()` lists the same
under `report.schema_kinds`.

## Report Schemas

Define the structure of reports.

### Create Schema

```php
<?php

use Enlivy\EnlivyClient;

$client = new EnlivyClient([
    'api_key' => '1|your_token',
    'organization_id' => 'org_xxx',
]);

$schema = $client->reportSchemas->create([
    'kind' => 'general',
    'title' => 'Weekly Sales Report',
    'title_lang_map' => ['en' => 'Weekly Sales Report'],
    'description_lang_map' => ['en' => 'Track weekly sales performance'],
    'frequency' => 'weekly',
]);

echo "Schema created: {$schema->id}\n";
```

`acknowledgement` defaults to the kind's first option and must be one the kind allows. Once any report
was filed under a schema, its kind no longer changes: `kind_locked` reads true.

### List Schemas

```php
<?php

$schemas = $client->reportSchemas->list([
    'kind' => 'work_report',
    'include' => ['report_schema_fields'],
]);

foreach ($schemas as $schema) {
    echo "{$schema->title} ({$schema->kind})\n";
    foreach ($schema->report_schema_fields->data ?? [] as $field) {
        echo "  - {$field->title} ({$field->type})\n";
    }
}
```

## Schema Fields

Define fields within a schema.

### Create Fields

```php
<?php

// Text field
$summary = $client->reportSchemaFields->create('org_repschema_xxx', [
    'title' => 'Summary',
    'type' => 'text',
    'is_required' => true,
    'order' => 1,
]);

// Number field
$dealsClosed = $client->reportSchemaFields->create('org_repschema_xxx', [
    'title' => 'Deals Closed',
    'type' => 'number',
    'is_required' => true,
    'order' => 2,
]);

// Amount of money
$revenue = $client->reportSchemaFields->create('org_repschema_xxx', [
    'title' => 'Total Revenue',
    'type' => 'number_currency',
    'is_required' => true,
    'order' => 3,
]);

// Date field
$weekEnding = $client->reportSchemaFields->create('org_repschema_xxx', [
    'title' => 'Week Ending',
    'type' => 'date',
    'is_required' => true,
    'order' => 4,
]);

// Select field: its choices, per language
$performance = $client->reportSchemaFields->create('org_repschema_xxx', [
    'title' => 'Performance Rating',
    'type' => 'select',
    'is_required' => false,
    'order' => 5,
    'options_lang_map' => [
        'en' => [
            ['key' => 'excellent', 'value' => 'Excellent'],
            ['key' => 'good', 'value' => 'Good'],
            ['key' => 'average', 'value' => 'Average'],
        ],
    ],
]);
```

The first argument is the schema's id. `title` and `type` are required; `title_lang_map`,
`description_lang_map` and `instructions_lang_map` hold their texts per language, up to 100 choices fit in a
language, and `default` presets the answer. A report answers a field under the field's id.

### Field Types

| Type | Description |
|------|-------------|
| `text` | Single line text |
| `textarea` | Multi-line text |
| `editor` | Formatted text |
| `number` | Numeric value |
| `number_currency` | Money amount |
| `number_percentage` | Percentage |
| `date` | Date |
| `datetime` | Date and time |
| `select`, `radio` | One of the choices in `options_lang_map` |
| `checkbox` | Choices from `options_lang_map` |
| `true_false` | Yes or no |
| `timesheet`, `timesheet_with_text` | Spans of worked time, added up in the report's `worked_minutes` |
| `organization_user` | A person of the organization |
| `organization_user_role` | A role of the organization |

The values are `Enums\Fields`.

## Creating Reports

`report_map` holds the answers, each under the id of its field. The samples name the fields created above by made-up ids.

### Basic Report

```php
<?php

$report = $client->reports->create([
    // Required fields
    'organization_report_schema_id' => 'org_repschema_xxx',
    'organization_user_id' => 'org_user_xxx', // Who submitted the report

    // The answers, by the id of the field
    'report_map' => [
        'org_rep_sch_f_summary' => 'Strong week with 3 major deals closed.',
        'org_rep_sch_f_deals' => 5,
        'org_rep_sch_f_revenue' => 45000.00,
        'org_rep_sch_f_week' => '2026-02-08',
        'org_rep_sch_f_performance' => 'excellent',
    ],
]);

echo "Report created: {$report->id}\n";
```

### Report with Project Assignment

```php
<?php

$report = $client->reports->create([
    'organization_report_schema_id' => 'org_repschema_xxx',
    'organization_user_id' => 'org_user_xxx',
    'organization_project_id' => 'org_proj_xxx', // Link to project

    'report_map' => [
        'org_rep_sch_f_summary' => 'Project milestone completed ahead of schedule.',
        'org_rep_sch_f_deals' => 2,
        'org_rep_sch_f_revenue' => 30000.00,
        'org_rep_sch_f_week' => '2026-02-08',
    ],
]);
```

### Work Report for a Period and a Recipient

```php
<?php

$report = $client->reports->create([
    'organization_report_schema_id' => 'org_repschema_work', // a schema whose kind is work_report
    'organization_user_id' => 'org_user_xxx',
    'period_from' => '2026-10-01',
    'period_to' => '2026-10-15',
    'recipient_organization_user_id' => 'org_user_client_xxx',
    'organization_task_id' => 'org_task_xxx',
    'links' => [
        ['type' => 'invoice', 'id' => 'org_inv_xxx'],
        ['type' => 'contract', 'id' => 'org_cont_xxx'],
    ],
    'report_map' => [
        'org_rep_sch_f_work_summary' => 'Phase one delivered.', // a field of that schema
    ],
]);

echo "{$report->status}, {$report->worked_minutes} minutes\n";
```

- `period_from` and `period_to` are required for a kind that covers a period and refused otherwise;
  the same holds for `recipient_organization_user_id` by the table above.
- `links` takes up to 20 records the kind may link to; sending it replaces the list. A report filed
  for a task without `links` takes the task's links. Linking needs the right to view each record.
- `status` is `submitted` unless you send `draft`. Submitting a report filed for a task that asked
  for this schema (`requested_report_schema_id`) completes the task.
- `worked_minutes` is what the report's timesheet answers add up to, null without a timesheet.

### Report with Locale and Timestamp

```php
<?php

$report = $client->reports->create([
    'organization_report_schema_id' => 'org_repschema_xxx',
    'organization_user_id' => 'org_user_xxx',

    // Optional metadata
    'locale' => 'en',
    'report_date' => '2026-02-08', // Date of the report (Y-m-d)

    'report_map' => [
        'org_rep_sch_f_summary' => 'Weekly performance summary.',
        'org_rep_sch_f_deals' => 4,
        'org_rep_sch_f_revenue' => 38000.00,
        'org_rep_sch_f_week' => '2026-02-08',
        'org_rep_sch_f_performance' => 'good',
    ],
]);
```

## Listing Reports

### Basic List

```php
<?php

$reports = $client->reports->list();

foreach ($reports as $report) {
    echo "Report: {$report->id}\n";
    echo "  Schema: {$report->organization_report_schema_id}\n";
    echo "  Submitted by: {$report->organization_user_id}\n";
}
```

### Filter by Schema

```php
<?php

$reports = $client->reports->list([
    'organization_report_schema_id' => 'org_repschema_xxx',
    'include' => ['report_schema', 'organization_user'],
]);

foreach ($reports as $report) {
    echo "Report by {$report->organization_user?->data->first_name}\n";
    echo "  Revenue: {$report->report_map['org_rep_sch_f_revenue']}\n";
    echo "  Deals: {$report->report_map['org_rep_sch_f_deals']}\n";
}
```

### Filter by User

```php
<?php

$reports = $client->reports->list([
    'organization_user_id' => 'org_user_xxx',
]);

foreach ($reports as $report) {
    echo "Report: {$report->id}\n";
    if ($report->report_date) {
        echo "  Reported: {$report->report_date}\n";
    }
}
```

### Filter by Project

```php
<?php

$reports = $client->reports->list([
    'organization_project_id' => 'org_proj_xxx',
]);
```

### Lifecycle and Links

```php
<?php

$waiting = $client->reports->list([
    'awaiting_acknowledgement' => true,
    'recipient_organization_user_id' => 'org_user_client_xxx',
]);

$aboutInvoice = $client->reports->list([
    'linked_type' => 'invoice',
    'linked_id' => 'org_inv_xxx',
    'include' => ['links'],
]);
```

`kind`, `status`, `organization_task_id` and `recipient_organization_user_id` filter too.
`linked_type` and `linked_id` go together.

The `links` include answers each linked record as its summary for the reader, grouped by kind as the
report prints them: `entity`, `id`, `reference`, `title`, `status`, `meta` and `opens`. A record the
reader may not open keeps only `entity`, `id` and `reference`, with `opens` false; in the portal, what
opens is what the reader's own portal shows them.

## Retrieving a Report

```php
<?php

$report = $client->reports->retrieve('org_rep_xxx', [
    'include' => ['report_schema', 'organization_user', 'organization_project'],
]);

echo "Report: {$report->id}\n";
echo "Schema: {$report->report_schema?->data->title}\n";
echo "Submitted by: {$report->organization_user?->data->first_name}\n";

if ($project = $report->organization_project?->data) {
    echo "Project: {$project->title_lang_map['en']}\n";
}

echo "Data:\n";
foreach ($report->report_map ?? [] as $field => $value) {
    echo "  {$field}: {$value}\n";
}
```

## Status and Acknowledgement

| Field | Meaning |
|-------|---------|
| `status` | `draft` (in the portal its author's alone; the back office sees it too), `submitted` (final for its author), `acknowledged` (final for everyone) |
| `acknowledgement` | The schema's: `none`, `optional` or `required` |
| `awaiting_acknowledgement` | Submitted for a recipient under a schema that asks for acknowledgement, and not acknowledged yet |
| `submitted_at`, `acknowledged_at`, `acknowledged_by_organization_user_id` | When it was submitted and acknowledged, and by whom |

Only the recipient acknowledges, from the customer portal:

```php
<?php

use Enlivy\EnlivyPortalClient;

$portal = new EnlivyPortalClient([
    'portal_token' => 'session-uuid-token',
    'organization_id' => 'org_xxx',
]);

$report = $portal->reports->acknowledge('org_rep_xxx');
```

## Updating a Report

```php
<?php

$report = $client->reports->update('org_rep_xxx', [
    'report_map' => [
        'org_rep_sch_f_summary' => 'Updated summary with additional notes.',
        'org_rep_sch_f_deals' => 6, // Corrected
        'org_rep_sch_f_revenue' => 52000.00, // Updated
        'org_rep_sch_f_week' => '2026-02-08',
        'org_rep_sch_f_performance' => 'excellent',
    ],
]);

echo "Report updated: {$report->id}\n";
```

`report_map` replaces the answers that are there, so send all of them: one you leave out is gone.

The back office may correct any report, acknowledged ones too, move it to another project or author,
and switch it to another schema of the same kind (send `report_map` with it). A draft is submitted by
sending `'status' => 'submitted'`. The `author_portal_access` include says whether the author can
still edit it in the portal, and until when:

```php
<?php

$report = $client->reports->retrieve('org_rep_xxx', ['include' => ['author_portal_access']]);

if ($report->author_portal_access['can_edit']) {
    echo "The author may edit until " . ($report->author_portal_access['can_edit_until'] ?? 'no end') . "\n";
}
```

`links`, `schema_snapshot` and `author_portal_access` are read directly, not through `data`.

## Deleting a Report

```php
<?php

// Soft delete
$client->reports->delete('org_rep_xxx'); // answers {"status": "ok"}
```

## Restoring a Report

```php
<?php

$client->reports->restore('org_rep_xxx'); // a status too: read the record with retrieve()
```

## Field Reference

### Report Fields

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| `organization_report_schema_id` | string | Yes | Schema ID defining report structure |
| `organization_user_id` | string | Yes | User who submitted the report |
| `report_map` | object | No | The answers, by the id of the field |
| `organization_project_id` | string | No | Link to project |
| `locale` | string | No | Report locale |
| `report_date` | date (Y-m-d) | No | Date of the report |
| `period_from`, `period_to` | date (Y-m-d) | By kind | The period a `work_report` covers |
| `recipient_organization_user_id` | string | By kind | Who the report is for |
| `organization_task_id` | string | No | The task that asked for it |
| `links` | array | No | `type` and `id` of the records it is about |
| `status` | string | No | `draft` or `submitted` (default) |

### Include Options

| Include | Description |
|---------|-------------|
| `report_schema` | Report schema details |
| `report_schema.report_schema_fields` | The schema with its fields |
| `organization_user` | Submitting user details |
| `organization_user_role` | The author's role |
| `organization_project` | Linked project details |
| `organization_task` | The task that asked for the report |
| `recipient_organization_user` | Who the report is for |
| `acknowledged_by_organization_user` | Who acknowledged it |
| `links` | The linked records as summaries for the reader (`entity`, `id`, `reference`, `title`, `status`, `meta`, `opens`) |
| `schema_snapshot` | The schema as it stood when the report was filed |
| `author_portal_access` | Whether the author can still edit it in the portal |
| `organization` | Organization details |
| `deleted_by_user` | User who deleted |

## Downloading a Report

A report prints as a PDF in the `standard` or the `compact` layout (`$client->frontend->all()` lists
them under `report.document_layouts`), in a language or `auto` for the report's own. A linked record
prints its figures only to a reader who may open it.

```php
<?php

$pdf = $client->reports->download('org_rep_xxx');
file_put_contents('report.pdf', $pdf);

$compact = $client->reports->download('org_rep_xxx', ['layout' => 'compact', 'locale' => 'ro']);
```

## Emailing a Report

A submitted report can be emailed to its recipient, or to another address, with up to ten copies. It
travels as it prints, with its PDF attached. A linked record shows its figures and a link only to a
receiver whose Customer Portal opens it, and the portal button appears only when the receiver can open
the report there. A draft is refused, and so is an organization with no
[email account connected](invoices.md#is-an-email-account-connected) (409).

```php
<?php

$client->reports->email('org_rep_xxx');

$client->reports->email('org_rep_xxx', [
    'send_to' => 'client@example.com',
    'cc' => ['accounts@example.com'],
    'message' => 'This week in short.',
    'locale' => 'ro',
]);
```

Each send is kept once, however many times delivery was retried:

```php
<?php

$sends = $client->reportNotificationLogs->list([
    'organization_report_id' => 'org_rep_xxx',
    'include' => ['report'],
]);

foreach ($sends as $send) {
    echo $send->sent_to;
    var_dump($send->sent_cc);
    echo $send->subject;
}

$client->reportNotificationLogs->delete('org_rep_n_log_xxx');
$client->reportNotificationLogs->restore('org_rep_n_log_xxx');
```

Email up to 100 reports in one call. Each is answered on its own:

```php
<?php

$client->reports->bulk([
    'action' => 'email',
    'ids' => ['org_rep_xxx', 'org_rep_yyy'],
]);
```

## In the Customer Portal

A portal reader sees their own reports and others' as their [access grants](portal-access.md) allow,
plus submitted reports addressed to them. Each report carries `can_edit`, `can_edit_until` (null when
there is no end) and `can_acknowledge` for the reader. The portal list takes the back office filters
except `organization_user_id` and `organization_user_role_id`. The portal overview
(`$portal->profile->overview()`) counts `reports.awaiting_my_acknowledgement_count` and answers
`capabilities.report_filing`, whether the reader can file a report now. `awaiting_acknowledgement` alone
lists every report waiting on anyone the reader can see; add the reader as recipient for their own.

```php
<?php

use Enlivy\EnlivyPortalClient;

$portal = new EnlivyPortalClient([
    'portal_token' => 'session-uuid-token',
    'organization_id' => 'org_xxx',
]);

$me = $portal->profile->retrieve();

$toAcknowledge = $portal->reports->list([
    'awaiting_acknowledgement' => true,
    'recipient_organization_user_id' => $me->id,
]);

$fileable = $portal->reportSchemas->list(['access_ability' => 'create']);
```

A person files a report for a task only when they are one of its assignees, and cannot link records
from the portal. A report filed in a project is written for someone in that project:
`$portal->projectMembers->reportRecipients($projectId)` lists who, to whoever may file there. A portal
reader downloads a report their access opens with `$portal->reports->download($id)`, taking the same
`layout` and `locale` as the back office.

```php
<?php

use Enlivy\EnlivyPortalClient;

$portal = new EnlivyPortalClient([
    'portal_token' => 'session-uuid-token',
    'organization_id' => 'org_xxx',
]);

$recipients = $portal->projectMembers->reportRecipients('org_proj_xxx');

$pdf = $portal->reports->download('org_rep_xxx', ['layout' => 'compact']);
```

## Complete Example: KPI Reporting System

```php
<?php

use Enlivy\Enlivy;
use Enlivy\EnlivyClient;
use Enlivy\Exception\ValidationException;

Enlivy::setApiKey('1|your_token');
Enlivy::setOrganizationId('org_xxx');

$client = new EnlivyClient();

try {
    // 1. Create schema
    $schema = $client->reportSchemas->create([
        'kind' => 'general',
        'title' => 'Monthly KPI Report',
        'description_lang_map' => ['en' => 'Track monthly key performance indicators'],
        'frequency' => 'on_demand',
    ]);

    echo "Schema created: {$schema->id}\n";

    // 2. Add fields
    $fields = [
        'month' => ['title' => 'Month', 'type' => 'date', 'order' => 1, 'is_required' => true],
        'new_customers' => ['title' => 'New Customers', 'type' => 'number', 'order' => 2, 'is_required' => true],
        'revenue' => ['title' => 'Revenue', 'type' => 'number_currency', 'order' => 3, 'is_required' => true],
        'churn_rate' => ['title' => 'Churn Rate', 'type' => 'number_percentage', 'order' => 4, 'is_required' => true],
        'notes' => ['title' => 'Notes', 'type' => 'textarea', 'order' => 5, 'is_required' => false],
    ];

    $fieldIds = [];
    foreach ($fields as $key => $field) {
        $fieldIds[$key] = $client->reportSchemaFields->create($schema->id, $field)->id;
    }

    echo "Added " . count($fields) . " fields\n";

    // 3. Name whose report it is
    $user = $client->organizationUsers->retrieve('org_user_xxx');

    // 4. Create monthly report
    $report = $client->reports->create([
        'organization_report_schema_id' => $schema->id,
        'organization_user_id' => $user->id,
        'report_date' => '2026-01-31',
        'report_map' => [
            $fieldIds['month'] => '2026-01-01',
            $fieldIds['new_customers'] => 47,
            $fieldIds['revenue'] => 125000.00,
            $fieldIds['churn_rate'] => 2.5,
            $fieldIds['notes'] => 'Strong start to the year. Focus on retention.',
        ],
    ]);

    echo "Report created: {$report->id}\n";

    // 5. Retrieve and display
    $report = $client->reports->retrieve($report->id, [
        'include' => ['report_schema', 'organization_user'],
    ]);

    echo "\n--- Report Summary ---\n";
    echo "Schema: {$report->report_schema?->data->title}\n";
    echo "Submitted by: {$report->organization_user?->data->first_name}\n";
    echo "New Customers: {$report->report_map[$fieldIds['new_customers']]}\n";
    echo "Revenue: {$report->report_map[$fieldIds['revenue']]}\n";
    echo "Churn Rate: {$report->report_map[$fieldIds['churn_rate']]}%\n";

} catch (ValidationException $e) {
    echo "Validation error: {$e->getMessage()}\n";
    print_r($e->errors());
}
```

## Related

- [Projects](projects.md) - Reports within projects
- [Portal Access](portal-access.md) - Who files and reads which reports in the portal
- [Tasks](tasks.md) - Tasks that ask for a report
- [Organization Users](users.md) - Report submitters
