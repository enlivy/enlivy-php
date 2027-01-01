# Prospects (CRM)

Manage your sales pipeline with prospects, statuses, and activities.

## Key Concepts

### Prospect vs OrganizationUser

| Entity | Purpose | Can Be Invoiced? |
|--------|---------|------------------|
| **Prospect** | Sales lead in your pipeline | No |
| **OrganizationUser** | Actual customer in your system | Yes (with proper role) |

A prospect represents a potential deal. Once won, you typically create an OrganizationUser and link them together.

## Creating a Prospect

### Basic Prospect

```php
<?php

use Enlivy\EnlivyClient;

$client = new EnlivyClient([
    'api_key' => '1|your_token',
    'organization_id' => 'org_xxx',
]);

// Either first_name OR company_name is required
$prospect = $client->prospects->create([
    'title' => 'Website Redesign Project',
    'first_name' => 'John',
    'last_name' => 'Doe',
    'email' => 'john.doe@example.com',
    'company_name' => 'Acme Corporation',
]);

echo "Prospect created: {$prospect->id}\n";
echo "Title: {$prospect->title}\n";
```

### Prospect with Full Details

```php
<?php

$prospect = $client->prospects->create([
    // Title (deal name)
    'title' => 'Enterprise CRM Implementation',

    // Contact info (either first_name or company_name required)
    'first_name' => 'Sarah',
    'last_name' => 'Johnson',
    'email' => 'sarah.johnson@bigcorp.com',
    'phone_number' => '555123456',
    'phone_number_country_code' => 'US',
    'company_name' => 'BigCorp Industries',
    'country_code' => 'US',

    // Where they are on the web (optional array)
    'links' => [
        ['kind' => 'website', 'url' => 'https://bigcorp.example'],
        ['kind' => 'linkedin', 'url' => 'https://linkedin.com/in/sarah-johnson'],
    ],

    // Deal info
    'budget' => 75000,
    'budget_currency' => 'USD',
    'summary' => 'Looking for a complete CRM solution with custom integrations.',

    // Source tracking
    'source_type' => 'inbound', // or outbound
    'source_channel' => 'website',
    'source_medium' => 'cpc',
    'source_campaign' => 'google-ads-q1',
    'source_term' => 'accounting software',
    'source_content' => 'hero-cta-b',
    'source_click_id' => 'GCLID-xxx',
    'source_referrer_organization_user_id' => 'org_user_referrer_xxx', // Optional referrer

    // Pipeline position. Without one, the prospect is on no board
    'organization_prospect_stage_id' => 'org_pros_stat_qualified',

    // Assignment
    'assigned_organization_user_id' => 'org_user_sales_rep_xxx',
    'assigned_organization_project_id' => 'org_proj_xxx',

    // Link to existing customer (if converting or re-engaging)
    'linked_organization_user_id' => 'org_user_xxx',
]);

echo "Created: {$prospect->title}\n";
echo "Budget: {$prospect->budget} {$prospect->budget_currency}\n";
```

Each link's `kind` is one of `Enums\WebLinkKinds`: `website` for a page the prospect publishes,
`directory` for a listing somebody else publishes about them, or a named network such as
`linkedin` or `github`. A `url` typed without a scheme gets `https://`. Up to 25 links, each with
an optional `label`; sending `links` replaces the whole list, since a link has no id to match on.

### Prospect with State Tracking

```php
<?php

// Create prospect with qualification state
$prospect = $client->prospects->create([
    'first_name' => 'Alex',
    'last_name' => 'Chen',
    'email' => 'alex@startup.io',
    'company_name' => 'Tech Startup Inc',
    'title' => 'SaaS Integration',
    'budget' => 25000,
    'budget_currency' => 'USD',

    // Also state_disqualified_at, state_won_at and state_lost_at
    'state_qualified_at' => '2026-02-05T10:30:00Z',
]);
```

## Listing Prospects

### Basic List

```php
<?php

$prospects = $client->prospects->list();

foreach ($prospects as $prospect) {
    $name = $prospect->company_name ?? "{$prospect->first_name} {$prospect->last_name}";
    echo "{$prospect->title} - {$name}\n";
}
```

### With Pagination

```php
<?php

$prospects = $client->prospects->list([
    'page' => 1,
    'limit' => 25,
    'order_by' => 'created_at',
    'order' => 'desc', // Newest first, the default
]);

echo "Total prospects: {$prospects->getTotalCount()}\n";
```

### With Filters

```php
<?php

// By stage
$qualified = $client->prospects->list([
    'organization_prospect_stage_id' => 'org_pros_stat_qualified',
]);

// By assigned user
$myProspects = $client->prospects->list([
    'assigned_organization_user_id' => 'org_user_xxx',
]);

// By project
$projectProspects = $client->prospects->list([
    'assigned_organization_project_id' => 'org_proj_xxx',
]);

// By source
$inboundLeads = $client->prospects->list([
    'source_type' => 'inbound',
]);

// By campaign attribution
$campaignLeads = $client->prospects->list([
    'source_channel' => 'google',
    'source_medium' => 'cpc',
    'source_campaign' => 'spring-2026',
]);

// Only prospects with no activity for longer than their stage allows
$stalled = $client->prospects->list([
    'is_stalled' => true,
]);
```

### With Related Data

```php
<?php

$prospects = $client->prospects->list([
    'include' => ['organization_prospect_stage', 'assigned_organization_user', 'assigned_organization_project', 'linked_organization_user'],
]);

foreach ($prospects as $prospect) {
    echo "{$prospect->title}\n";

    if ($stage = $prospect->organization_prospect_stage?->data) {
        echo "  Stage: {$stage->title_lang_map['en']}\n";
    }

    if ($assignee = $prospect->assigned_organization_user?->data) {
        echo "  Assigned to: {$assignee->name}\n";
    }
}
```

## Kanban Board View

Get prospects organized by stage for a kanban board. It is the first pipeline's; each has
[its own](#board-for-one-pipeline). A column holds its first 20 cards and its `total_count`: read the rest with `list()`
and `organization_prospect_stage_id`.

```php
<?php

$board = $client->prospects->board();

// Narrowed to a project and a date window
$board = $client->prospects->board([
    'assigned_organization_project_id' => 'org_proj_xxx',
    'created_at_from' => '2026-08-01T00:00:00Z',
    'created_at_to' => '2026-08-31T23:59:59Z',
]);

foreach ($board->columns as $column) {
    echo "=== {$column->stage->title_lang_map['en']} ({$column->total_count}) ===\n";

    foreach ($column->prospects as $prospect) {
        echo "  - {$prospect->title}\n";
    }
}
```

## Pipeline Analytics

Aggregate views over the pipeline, one per type. `start_date` and `end_date` are required; the window can be
narrowed by owner, project or source, and money can be reported in a single currency.

```php
<?php

$window = [
    'start_date' => '2026-08-01T00:00:00Z',
    'end_date' => '2026-08-31T23:59:59Z',
    'convert_to_currency' => 'EUR',
];

// The types there are, each with its title
$types = $client->analytics->prospects();

$summary     = $client->analytics->prospectsByType('summary', $window);
$funnel      = $client->analytics->prospectsByType('funnel', $window);
$transitions = $client->analytics->prospectsByType('transitions', $window);
$stalled     = $client->analytics->prospectsByType('stalled', $window);
```

| Type | Answers |
|------|---------|
| `summary` | Of the prospects created in the window: totals, and breakdowns by stage, stage type, owner, project, source type, channel, campaign, and budget |
| `funnel` | How the prospects created in the window moved through the stages, including its proposal and paid stages, plus what could not be attributed |
| `transitions` | The moves made in the window, counted stage to stage, with how long prospects sat in the stage they left |
| `stalled` | Per stage with a threshold: how many are stuck now, and for how long. The two dates are required but change nothing here |

Narrowing accepts `assigned_organization_user_id`, `assigned_organization_project_id` and
`source_type`. Read the answers as plain objects.

## Retrieving a Prospect

```php
<?php

$prospect = $client->prospects->retrieve('org_pros_xxx', [
    'include' => ['organization_prospect_stage', 'assigned_organization_user', 'linked_organization_user'],
]);

echo "Prospect: {$prospect->title}\n";
echo "Contact: {$prospect->first_name} {$prospect->last_name}\n";
echo "Company: {$prospect->company_name}\n";
echo "Email: {$prospect->email}\n";

if ($stage = $prospect->organization_prospect_stage?->data) {
    echo "Stage: {$stage->title_lang_map['en']}\n";
}

echo "Budget: {$prospect->budget} {$prospect->budget_currency}\n";
echo "Summary: {$prospect->summary}\n";

if ($customer = $prospect->linked_organization_user?->data) {
    echo "Linked to customer: {$customer->id}\n";
}
```

## Updating a Prospect

```php
<?php

$prospect = $client->prospects->update('org_pros_xxx', [
    'budget' => 85000,
    'summary' => 'Updated scope: includes mobile app development.',
]);
```

### Mark as Won/Lost

These fields record when it happened. They do not move the card: the prospect stays in its stage. To do both, move it
to a stage whose `stage_type` is `qualified`, `won`, `lost` or `disqualified`
([below](#move-a-prospect-to-a-stage)): the matching `state_*_at` is then written by itself, five minutes later if the
prospect is still there.

```php
<?php

// Mark as won
$prospect = $client->prospects->update('org_pros_xxx', [
    'state_won_at' => gmdate('Y-m-d\TH:i:s\Z'),
]);

// Mark as lost with reason
$prospect = $client->prospects->update('org_pros_xxx', [
    'state_lost_at' => gmdate('Y-m-d\TH:i:s\Z'),
    'state_lost_reason' => 'Budget constraints - competitor offered lower price',
]);

// Mark as disqualified
$prospect = $client->prospects->update('org_pros_xxx', [
    'state_disqualified_at' => gmdate('Y-m-d\TH:i:s\Z'),
    'state_disqualified_reason' => 'Not a good fit for our services',
]);
```

## Pipelines and Stages

A **pipeline** holds an ordered set of **stages**; a prospect sits in one stage at most,
and each pipeline has its own kanban board.

### List Pipelines

```php
<?php

$pipelines = $client->prospectPipelines->list([
    'include' => 'stages',
]);

foreach ($pipelines->data as $pipeline) {
    echo "{$pipeline->order}. {$pipeline->title_lang_map['en']}\n";
}
```

### Create a Pipeline

```php
<?php

$pipeline = $client->prospectPipelines->create([
    'title_lang_map' => ['en' => 'Enterprise'],
    'description_lang_map' => ['en' => 'Deals over 50k'],
    'rgba_color_code' => '156, 39, 176, 1',
    'order' => 2,
]);
```

### Board for One Pipeline

```php
<?php

$board = $client->prospectPipelines->board('org_pros_pipe_xxx', [
    'stage_types' => 'open',
    'assigned_organization_user_id' => 'org_user_xxx',
]);
```

### List Stages

```php
<?php

$stages = $client->prospectStages->list([
    'organization_prospect_pipeline_id' => 'org_pros_pipe_xxx',
    'include' => 'pipeline',
]);

foreach ($stages->data as $stage) {
    echo "{$stage->order}. {$stage->title_lang_map['en']} ({$stage->stage_type})\n";
}
```

### Create a Stage

```php
<?php

$stage = $client->prospectStages->create([
    'organization_prospect_pipeline_id' => 'org_pros_pipe_xxx',
    'title_lang_map' => ['en' => 'Technical Review'],
    'stage_type' => \Enlivy\Enums\Prospect\StageTypes::OPEN->value,
    'rgba_color_code' => '156, 39, 176, 1',
    'order' => 4,
    'is_stuck_threshold_days' => 14,
]);
```

`is_stuck_threshold_days` is a day count, not a flag: a prospect in the stage whose latest activity, or its creation
where it has none, is older than that is stalled, in the `is_stalled` filter and in the analytics. Any new activity ends
it. `0` or null sets no threshold.

### Reorder Stages

```php
<?php

$stages = $client->prospectStages->reorder([
    'organization_prospect_stage_ids' => ['org_pros_stat_new', 'org_pros_stat_qualified', 'org_pros_stat_won'],
    'number_from' => 1, // the first position, 1 when left out
]);

foreach ($stages as $stage) {
    echo "{$stage->id}: {$stage->order}\n";
}
```

The stages take the positions from `number_from` on, in the order you name them. Each id is named once.
The answer is the list of those stages with their `order`. It takes the includes of `prospectStages`.

### Move a Prospect to a Stage

```php
<?php

$prospect = $client->prospects->update('org_pros_xxx', [
    'organization_prospect_stage_id' => 'org_pros_stat_qualified',
]);
```

Moving a prospect can email them. Where a live [engagement sequence](engagement.md) writes to prospects of that stage, the
move starts it at once, with `update()` and `advance()` alike.

### Advance to the Next Stage

A stage's paths say where a prospect can go next, and `advance()` follows one that leads out of
the prospect's current stage. A stage lists them under its `paths` include. A path can ask for a `description`, an
`outcome` or a report with the move: without it the call is a `422`.

```php
<?php

$prospect = $client->prospects->advance('org_pros_xxx', [
    'organization_prospect_stage_path_id' => 'org_pros_status_path_xxx',
    'description' => 'Client confirmed budget and timeline.',
]);
```

Deleting a stage also deletes the paths into and out of it, and restoring the stage brings back
the ones removed with it, unless the stage at their other end is still deleted. A path cannot lead
to a deleted stage.

### Arrange Cards Within a Column

A board column is read a page at a time, so a card is placed between neighbors rather than at an
index. `moveOnBoard()` reorders within the prospect's own column; changing column is `advance()` or
a stage update.

```php
<?php

$prospect = $client->prospects->moveOnBoard('org_pros_xxx', [
    'previous_organization_prospect_id' => 'org_pros_above',
    'next_organization_prospect_id' => 'org_pros_below',
]);

// Or to either end of the column
$client->prospects->moveOnBoard('org_pros_xxx', ['place' => 'top']);
```

The board sorts by `board_rank`, then newest first for cards nobody has placed. `board_rank` is
read-only and only `moveOnBoard()` sets it. A rank is lowercase letters and digits, so a plain
string comparison orders it as the server does. Sort any cards you cache that way, and name
neighbors in that order, or the move is refused.

## Finding and Merging Duplicates

`duplicates()` scores other prospects against one record; `merge()` folds them in.

```php
<?php

$candidates = $client->prospects->duplicates('org_pros_xxx');

foreach ($candidates->data as $candidate) {
    echo "{$candidate->organization_prospect_id}: {$candidate->confidence}\n";
    echo "  matched on: " . implode(', ', $candidate->signals) . "\n";

    if ($candidate->blockers !== []) {
        echo "  cannot merge: " . implode(', ', $candidate->blockers) . "\n";
    }
}
```

A candidate with a non-empty `blockers` list cannot be merged until the conflict is resolved.
`organization_proposals_count` and `organization_prospect_activities_count` tell you how much
history each candidate carries, so you can pick which record survives.

```php
<?php

$survivor = $client->prospects->merge('org_pros_xxx', [
    'merge_organization_prospect_ids' => ['org_pros_yyy', 'org_pros_zzz'],
    'field_choices' => [
        'email' => 'org_pros_yyy',
        'phone_number' => 'org_pros_xxx',
    ],
]);
```

`field_choices` decides, per field, which of the merged records wins. Anything left out
keeps the surviving prospect's own value, or takes a merged record's where it has none. The source is that of
the earliest record with one, and `created_at` the earliest. The merged records are deleted for good, with no
`restore()`, and their activities and proposals move to the survivor.

## Prospect Activities

Track interactions with prospects.

### Add Activity

```php
<?php

$activity = $client->prospectActivities->create([
    'organization_prospect_id' => 'org_pros_xxx',
    'title' => 'Discovery call',
    'description' => 'Discussed requirements and timeline.',
    'outcome' => 'Interested in a start in the second quarter.',
    'activity_at' => '2026-02-05T14:00:00Z',
    'performed_by_organization_user_id' => 'org_user_xxx',
]);

echo "Activity logged: {$activity->title}\n";
```

An activity has no kind of its own, so its `title`, the one required text, says what it was: a call, an email,
a meeting. A file or a report is attached with `organization_file_id` or `organization_report_id`.

### List Activities

```php
<?php

$activities = $client->prospectActivities->list([
    'organization_prospect_id' => 'org_pros_xxx',
    'order_by' => 'activity_at',
    'order' => 'desc',
]);

foreach ($activities as $activity) {
    echo "{$activity->title}\n";
    echo "  {$activity->activity_at}: {$activity->description}\n";
}

// Narrow to when the activity happened, rather than when it was recorded
$thisWeek = $client->prospectActivities->list([
    'activity_at_from' => '2026-08-17T00:00:00Z',
    'activity_at_to' => '2026-08-24T00:00:00Z',
]);
```

An activity that records a status move carries the pair it moved between,
`from_organization_prospect_stage_id` and `to_organization_prospect_stage_id`, so a history can be
read without resolving the status path. Both are null on activities that are not moves.

## Importing Prospects

Prospects load from a CSV through the shared import lane; see [Data Imports](data-imports.md) for the
lifecycle, polling and resuming. Columns are addressed by 1-based position:

```php
<?php

$import = $client->prospects->importCreate([
    'job_file' => new CURLFile('/path/to/prospects.csv'),
    'start_from_row' => 2,
    'default_organization_prospect_stage_id' => 'org_pros_stat_xxx',
    'field_position_company_name' => 1,
    'field_position_first_name' => 2,
    'field_position_email' => 3,
    'field_position_phone_number' => 4,
    'field_position_budget' => 5,
]);

$import = $client->prospects->importRetrieve($import->id);

if ($import->completed_at !== null) {
    print_r($import->summary_json);
}
```

## Deleting a Prospect

```php
<?php

$client->prospects->delete('org_pros_xxx'); // answers {"status": "ok"}
```

## Restoring a Prospect

```php
<?php

$client->prospects->restore('org_pros_xxx'); // a status too: read the record with retrieve()
```

## Field Reference

### Required Fields

| Field | Description |
|-------|-------------|
| `first_name` | First name (required if no `company_name`) |
| `company_name` | Company name (required if no `first_name`) |

### Optional Fields

| Field | Type | Description |
|-------|------|-------------|
| `title` | string | Deal/opportunity title |
| `last_name` | string | Last name |
| `email` | string | Email address |
| `phone_number` | string | Phone number |
| `phone_number_country_code` | string | Phone country code |
| `country_code` | string | Country code |
| `links` | array | Where the prospect is on the web (`kind`, `url`, optional `label`) |
| `budget` | number | Budget amount, from 0 to 999,999,999,999,999. The customer portal answers it as text |
| `budget_currency` | string | Budget currency (ISO 4217) |
| `summary` | string | Deal summary/notes |
| `source_type` | string | `inbound` or `outbound` |
| `source_channel` | string | Lead source channel |
| `source_medium` | string | Delivery medium the lead arrived through, e.g. `cpc`, `email` |
| `source_campaign` | string | Marketing campaign |
| `source_term` | string | Paid keyword the click was bought on |
| `source_content` | string | Which creative or link variant was clicked |
| `source_click_id` | string | Ad-network click identifier, for matching spend back to the lead |
| `source_referrer_organization_user_id` | string | Referrer user ID |
| `organization_prospect_stage_id` | string | Pipeline stage ID |
| `assigned_organization_user_id` | string | Assigned sales rep ID |
| `assigned_organization_project_id` | string | Assigned project ID |
| `linked_organization_user_id` | string | Linked customer ID |
| `state_qualified_at` | datetime | When qualified |
| `state_disqualified_at` | datetime | When disqualified |
| `state_disqualified_reason` | string | Disqualification reason, up to 255 characters |
| `state_won_at` | datetime | When won |
| `state_lost_at` | datetime | When lost |
| `state_lost_reason` | string | Loss reason, up to 255 characters |

`links` and every `source_*` field except `source_referrer_organization_user_id` are writable on the
customer-portal lane too (`$portal->prospects->create()` / `->update()`), so a lead captured through
a portal form carries the same attribution as one created through the back office.

`source_channel` is capped at 100 characters on both lanes; a longer value is a `422`.

## Complete Example: Sales Pipeline Workflow

```php
<?php

use Enlivy\Enlivy;
use Enlivy\EnlivyClient;
use Enlivy\Exception\ValidationException;

Enlivy::setApiKey('1|your_token');
Enlivy::setOrganizationId('org_xxx');

$client = new EnlivyClient();

try {
    // 1. Create new prospect from inbound lead
    $prospect = $client->prospects->create([
        'title' => 'E-commerce Platform Development',
        'first_name' => 'Emily',
        'last_name' => 'Chen',
        'email' => 'emily.chen@retailco.com',
        'company_name' => 'RetailCo',
        'phone_number' => '555987654',
        'phone_number_country_code' => 'US',
        'country_code' => 'US',
        'budget' => 120000,
        'budget_currency' => 'USD',
        'source_type' => 'inbound',
        'source_channel' => 'website',
        'summary' => 'Needs new e-commerce platform to replace legacy system.',
    ]);

    echo "New prospect: {$prospect->id}\n";

    // 2. Log your first reply. An activity is a note: it sends nothing
    $client->prospectActivities->create([
        'organization_prospect_id' => $prospect->id,
        'title' => 'Initial response',
        'description' => 'Sent introduction email with company overview.',
    ]);

    // 3. After discovery call - qualify and log
    $client->prospectActivities->create([
        'organization_prospect_id' => $prospect->id,
        'title' => 'Discovery call',
        'description' => 'Discussed requirements. Timeline: Q3 launch. Budget confirmed.',
    ]);

    $prospect = $client->prospects->update($prospect->id, [
        'state_qualified_at' => gmdate('Y-m-d\TH:i:s\Z'),
    ]);

    $prospect = $client->prospects->advance($prospect->id, [
        'organization_prospect_stage_path_id' => 'org_pros_status_path_qualified_xxx',
        'description' => 'Qualified: budget and timeline confirmed.',
    ]);

    echo "Advanced to: {$prospect->organization_prospect_stage_id}\n";

    // 4. Send a proposal, log it, and advance
    $proposal = $client->proposals->fromBillingPackage([
        'organization_billing_package_id' => 'org_bp_xxx',
        'organization_billing_package_payment_plan_id' => 'org_bp_pp_xxx',
        'organization_prospect_id' => $prospect->id,
    ]);
    $client->proposals->send($proposal->id);

    $client->prospectActivities->create([
        'organization_prospect_id' => $prospect->id,
        'title' => 'Proposal sent',
        'description' => "Sent proposal {$proposal->id}.",
    ]);

    $prospect = $client->prospects->advance($prospect->id, [
        'organization_prospect_stage_path_id' => 'org_pros_status_path_proposal_xxx',
        'description' => 'Proposal sent, awaiting feedback.',
    ]);

} catch (ValidationException $e) {
    echo "Error: {$e->getMessage()}\n";
    print_r($e->errors());
}
```

Later, when they accept, make them a customer:

```php
<?php

use Enlivy\Exception\ValidationException;

try {
    $prospect = $client->prospects->retrieve('org_pros_xxx');

    // 5. Find the role of a customer
    $roles = $client->userRoles->list(['limit' => 50]);
    $customerRoles = array_filter($roles->data, fn ($role) => $role->can_be_invoiced && $role->is_business_entity);
    $customerRole = reset($customerRoles) ?: throw new RuntimeException('Create a business customer role first.');

    // 6. Create the customer from what the prospect holds
    $customer = $client->organizationUsers->create([
        'name' => $prospect->company_name,
        'email' => $prospect->email,
        'country_code' => $prospect->country_code,
        'phone_number' => $prospect->phone_number,
        'phone_number_country_code' => $prospect->phone_number_country_code,
        'organization_user_role_id' => $customerRole->id,
    ]);

    // 7. Link the two, and mark the prospect as won
    $prospect = $client->prospects->update($prospect->id, [
        'linked_organization_user_id' => $customer->id,
        'state_won_at' => gmdate('Y-m-d\TH:i:s\Z'),
    ]);

    echo "Prospect converted to customer: {$customer->id}\n";
    echo "Ready to create invoices and contracts!\n";

} catch (ValidationException $e) {
    echo "Error: {$e->getMessage()}\n";
    print_r($e->errors());
}
```

## Related

- [Organization Users](users.md) - Create customers from won prospects
- [Proposals](proposals.md) - Send formal proposals to prospects
- [Projects](projects.md) - Manage prospects within projects
- [Data Imports](data-imports.md) - Bulk-load leads from a CSV file
- [Tasks](tasks.md) - Link follow-up work to a prospect (`organization_tasks` include)
