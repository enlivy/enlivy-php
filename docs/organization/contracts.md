# Contracts

Create, manage, and get e-signatures on contracts.

## Prerequisites

Before creating a contract, you need:
1. **OrganizationUsers** for both sender and receiver parties
2. **Contract status** configured in your organization
3. Optionally, a **contract prefix** for numbering

See [Organization Users](users.md) to create parties first.

## Contract Concepts

### Direction

| Direction | Description |
|-----------|-------------|
| `inbound` | Contract received from external party |
| `outbound` | Contract you send to external party |

### Source

| Source | Description |
|--------|-------------|
| `internal` | Contract generated in Enlivy |
| `uploaded` | Contract uploaded from external source |

### Category

| Category | Description |
|----------|-------------|
| `core` | Main/primary contract |
| `amendment` | Modification to existing contract (requires parent) |
| `addenda` | Addition to existing contract (requires parent) |
| `supplement` | Supplementary agreement (requires parent) |

## Creating a Contract

### Basic Contract (Uploaded/External)

```php
<?php

use Enlivy\EnlivyClient;

$client = new EnlivyClient([
    'api_key' => '1|your_token',
    'organization_id' => 'org_xxx',
]);

$contract = $client->contracts->create([
    // Required fields
    'title' => 'Service Agreement',
    'organization_sender_user_id' => 'org_user_sender_xxx',    // Your company
    'organization_receiver_user_id' => 'org_user_receiver_xxx', // Client
    'organization_contract_status_id' => 'org_cont_stat_draft_xxx',
    'category' => 'core',
    'direction' => 'outbound',
    'issued_at' => '2026-02-05T00:00:00Z',

    // Required for uploaded contracts
    'source' => 'uploaded',
    'number' => 'CONTRACT-2026-001',

    // Optional
    'locale' => 'en', // Defaults to organization locale if omitted
    'ends_at' => '2027-02-04T00:00:00Z',
    'renewed_at' => null,
]);

echo "Contract created: {$contract->id}\n";
echo "Number: {$contract->number}\n";
```

### Internal Contract with Content

```php
<?php

$contract = $client->contracts->create([
    // Required fields
    'title' => 'Software Development Agreement',
    'sub_title' => 'For Website Redesign Project',
    'organization_sender_user_id' => 'org_user_company_xxx',
    'organization_receiver_user_id' => 'org_user_client_xxx',
    'organization_contract_status_id' => 'org_cont_stat_draft_xxx',
    'category' => 'core',
    'direction' => 'outbound',
    'issued_at' => '2026-02-05T00:00:00Z',

    // Source
    'source' => 'internal',

    // For internal core contracts, prefix is required
    'organization_contract_prefix_id' => 'org_cont_pfx_xxx',

    // Optional: the layout of the document
    'layout' => 'template_1',

    // Contract dates
    'ends_at' => '2027-02-04T00:00:00Z',

    // Introduction section
    'content_introduction' => 'This Agreement is entered into as of the date last signed below.',

    // Signature disclaimer
    'content_signature_disclaimer' => 'By signing below, both parties agree to be bound by the terms of this Agreement.',

    // Contract chapters/sections
    'chapters' => [
        [
            'title' => 'Scope of Work',
            'content' => '<p>The Provider agrees to deliver the following services:</p><ul><li>Web design and development</li><li>Quality assurance testing</li><li>Deployment and launch support</li></ul>',
            'order' => 1,
        ],
        [
            'title' => 'Payment Terms',
            'content' => '<p>The Client agrees to pay a total of EUR 50,000, payable as follows:</p><ul><li>30% upon signing</li><li>40% upon design approval</li><li>30% upon project completion</li></ul>',
            'order' => 2,
        ],
        [
            'title' => 'Timeline',
            'content' => '<p>The project shall be completed within 6 months from the effective date.</p>',
            'order' => 3,
        ],
        [
            'title' => 'Confidentiality',
            'content' => '<p>Both parties agree to maintain confidentiality of all proprietary information exchanged during the project.</p>',
            'order' => 4,
        ],
    ],

    // Contract parties with signing requirements
    'parties' => [
        [
            'organization_user_id' => 'org_user_company_xxx',
            'party_type' => 'organization', // organization or individual
            'party_country_code' => 'RO',
            'first_name' => 'John',
            'last_name' => 'Smith',
            'role_in_organization' => 'CEO',
            'organization_name' => 'Tech Solutions SRL',
            'organization_type' => 'SRL',
            'organization_information' => [
                'cui' => '12345678',
                'registration_number' => 'J40/1234/2020',
            ],
            'contact_email_address' => 'john@techsolutions.ro',
            'appears_as_party' => true,
            'is_signature_required' => true,
            'order' => 1,
            'referenced_as_within_document' => 'Provider',
        ],
        [
            'organization_user_id' => 'org_user_client_xxx',
            'party_type' => 'organization',
            'party_country_code' => 'US',
            'first_name' => 'Jane',
            'last_name' => 'Doe',
            'role_in_organization' => 'CTO',
            'organization_name' => 'Client Corp',
            'organization_type' => 'LLC',
            'contact_email_address' => 'jane@clientcorp.com',
            'contact_phone_number' => '555123456',
            'contact_phone_number_country_code' => 'US',
            'appears_as_party' => true,
            'is_signature_required' => true,
            'order' => 2,
            'referenced_as_within_document' => 'Client',
        ],
    ],
]);

echo "Contract created: {$contract->id}\n";
echo "Number: {$contract->number}\n";
```

### Contract with Individual Party

```php
<?php

$contract = $client->contracts->create([
    'title' => 'Consulting Agreement',
    'organization_sender_user_id' => 'org_user_company_xxx',
    'organization_receiver_user_id' => 'org_user_freelancer_xxx',
    'organization_contract_status_id' => 'org_cont_stat_draft_xxx',
    'category' => 'core',
    'direction' => 'outbound',
    'issued_at' => '2026-02-05T00:00:00Z',
    'source' => 'internal',
    'organization_contract_prefix_id' => 'org_cont_pfx_xxx',

    'chapters' => [
        [
            'title' => 'Services',
            'content' => '<p>Consultant will provide marketing consulting services.</p>',
            'order' => 1,
        ],
    ],

    'parties' => [
        [
            'party_type' => 'organization',
            'party_country_code' => 'RO',
            'first_name' => 'Company',
            'last_name' => 'Representative',
            'organization_name' => 'Company SRL',
            'organization_type' => 'SRL',
            'appears_as_party' => true,
            'is_signature_required' => true,
            'order' => 1,
            'referenced_as_within_document' => 'Company',
        ],
        [
            // Individual party (not organization)
            'party_type' => 'individual',
            'party_country_code' => 'US',
            'organization_user_id' => 'org_user_consultant_xxx',
            'first_name' => 'Michael',
            'last_name' => 'Johnson',
            'contact_email_address' => 'michael@consultant.com',
            // A person is identified by documents, never by an information map
            'identity_documents' => [
                ['id' => 'org_useridoc_xxx'], // a document of the party's contact
            ],
            'appears_as_party' => true,
            'is_signature_required' => true,
            'order' => 2,
            'referenced_as_within_document' => 'Consultant',
        ],
    ],
]);
```

### Amendment to Existing Contract

```php
<?php

$amendment = $client->contracts->create([
    'title' => 'Amendment No. 1 to Service Agreement',
    'organization_sender_user_id' => 'org_user_company_xxx',
    'organization_receiver_user_id' => 'org_user_client_xxx',
    'organization_contract_status_id' => 'org_cont_stat_draft_xxx',

    // Reference parent contract
    'organization_contract_id' => 'org_cont_xxx', // a contract of category core
    'category' => 'amendment', // amendment, addenda, or supplement

    'direction' => 'outbound',
    'issued_at' => '2026-06-01T00:00:00Z',
    'source' => 'uploaded',
    'number' => 'AMEND-001',

    'chapters' => [
        [
            'title' => 'Amendment',
            'content' => '<p>Section 2 (Payment Terms) is hereby amended to extend payment deadline by 30 days.</p>',
            'order' => 1,
        ],
    ],

    // 'parties' as on the contract it changes
]);
```

### Pre-signed Uploaded Contract

```php
<?php

$contract = $client->contracts->create([
    'title' => 'Executed NDA',
    'organization_sender_user_id' => 'org_user_xxx',
    'organization_receiver_user_id' => 'org_user_yyy',
    'organization_contract_status_id' => 'org_cont_stat_active_xxx',
    'category' => 'core',
    'direction' => 'inbound',
    'issued_at' => '2026-01-15T00:00:00Z',
    'source' => 'uploaded',
    'number' => 'NDA-EXT-2026-001',

    // Already signed
    'signed_by_all_parties_at' => '2026-01-20T00:00:00Z',

    // Attach file if needed
    'organization_file_id' => 'org_file_xxx',
]);
```

## Party Identity

How completely a contract needs a party described before it can be issued, set per party via
`identity_requirement`. The levels are cumulative and follow what the document is for:

| Requirement | Needs |
|-------------|-------|
| `contact` | Somewhere to write to (the default) |
| `identity_document` | Also the party's identity document |
| `civil_registry` | Also the civil-registry data a company registry asks for |

```php
<?php

$contract = $client->contracts->create([
    'title' => 'Share Transfer Agreement',
    'organization_sender_user_id' => 'org_user_company_xxx',
    'organization_receiver_user_id' => 'org_user_xxx',
    'organization_contract_status_id' => 'org_cont_stat_draft_xxx',
    'source' => 'internal',
    'organization_contract_prefix_id' => 'org_cont_pfx_xxx',
    'category' => 'core',
    'direction' => 'outbound',
    'issued_at' => '2026-02-05T00:00:00Z',
    'parties' => [
        [
            'organization_user_id' => 'org_user_xxx',
            'party_type' => 'individual',
            'party_country_code' => 'RO',
            'first_name' => 'Ana',
            'last_name' => 'Popescu',
            'identity_requirement' => 'civil_registry',
            'party_citizenship' => 'RO',
            'birthdate' => '1990-05-15',
            'birthplace' => 'Cluj-Napoca',
        ],
    ],
]);
```

Which identity fields a level actually means is per country: the requirement names the tier, and the
country supplies the fields. A company party carries no birth data, so `civil_registry` asks the same
of it as `identity_document` does.

### Identity documents on a party

A person party keeps a copy of the documents it was written with in `identity_documents`, frozen with
the contract: a later change to the contact's documents does not change the contract. Each item is
stated one of three ways:

```php
<?php

$identityDocuments = [
    // A document of the party's contact, copied as it stands when the party is written
    ['id' => 'org_useridoc_xxx'],

    // A whole document, held to the same rules as $client->userIdentityDocuments->create()
    [
        'kind' => 'passport',
        'country_code' => 'RO',
        'information' => ['passport_number' => '000000000'],
        'issued_on' => '2020-01-01',
        'expiration_date' => '2030-01-01',
    ],

    // Or the copy the party already holds, as the contract answered it, sent back unchanged with its id
];

$client->contracts->update('org_cont_xxx', [
    'organization_contract_prefix_id' => 'org_cont_pfx_xxx',
    'parties' => [
        ['id' => 'org_cont_part_xxx', 'identity_documents' => $identityDocuments],
    ],
]);
```

- An `id` alone must be a document of that party's contact, otherwise `422`.
- A copy sent back under its `id` with any value changed is refused with `422`; to change it, send a
  whole document without that `id`.
- A company party takes no `identity_documents`; its `information` describes the representative. A
  person party is refused `information`.
- `identity_document` asks for one complete document, and an expired document identifies nobody.

`party_citizenship` is a 2-letter country code and `birthdate` must be in the past. The same three
fields are stored on the customer as `citizenship`, `birthdate` and `birthplace` (see
[Users](users.md)), so a party sourced from a customer arrives with them already filled.

A billing package's contract template declares `identity_requirement` in advance, so a document
generated from it arrives with the tier already set: see
[Billing Packages](billing-packages.md). Values are in
`Enlivy\Enums\Contract\PartyIdentityRequirements`.

## Listing Contracts

### Basic List

```php
<?php

$contracts = $client->contracts->list(['include' => ['contract_status']]);

foreach ($contracts as $contract) {
    $status = $contract->contract_status?->data->title_lang_map['en'] ?? 'No status';
    echo "{$contract->number}: {$contract->title} ({$status})\n";
}
```

### With Filters

```php
<?php

// Active contracts
$active = $client->contracts->list([
    'organization_contract_status_id' => 'org_cont_stat_active_xxx',
]);

// Contracts for specific party
$partyContracts = $client->contracts->list([
    'organization_receiver_user_id' => 'org_user_xxx',
]);

// Contracts by category
$coreContracts = $client->contracts->list([
    'category' => 'core',
]);

// Contracts by source
$uploadedContracts = $client->contracts->list([
    'source' => 'uploaded',
]);

// Contracts expiring soon
$expiringSoon = $client->contracts->list([
    'ends_at_from' => gmdate('Y-m-d\TH:i:s\Z'),
    'ends_at_to' => gmdate('Y-m-d\TH:i:s\Z', strtotime('+30 days')),
]);

// Contracts still waiting on a signature
$unsigned = $client->contracts->list(['awaiting_signature' => true]);

// Waiting on this party's signature, or only on the others'
$mine = $client->contracts->list([
    'organization_user_id' => 'org_user_xxx',
    'awaiting_my_signature' => true, // or 'awaiting_others_signature' => true
]);

// Outbound contracts
$outbound = $client->contracts->list([
    'direction' => 'outbound',
]);

// Contracts by locale
$romanianContracts = $client->contracts->list([
    'locale' => 'ro',
]);
```

### With Related Data

```php
<?php

$contracts = $client->contracts->list([
    'include' => ['sender_user', 'receiver_user', 'contract_status', 'contract_prefix', 'contract_chapters', 'contract_parties'],
]);

foreach ($contracts as $contract) {
    echo "{$contract->title}\n";
    echo "  From: {$contract->sender_user?->data->name}\n";
    echo "  To: {$contract->receiver_user?->data->name}\n";
    echo "  Status: {$contract->contract_status?->data->title_lang_map['en']}\n";

    if ($contract->contract_parties) {
        foreach ($contract->contract_parties->data as $party) {
            $signed = $party->is_signed ? 'Signed' : 'Pending';
            echo "  Party: {$party->first_name} {$party->last_name} - {$signed}\n";
        }
    }
}
```

## Retrieving a Contract

```php
<?php

$contract = $client->contracts->retrieve('org_cont_xxx', [
    'include' => ['sender_user', 'receiver_user', 'contract_status', 'contract_chapters', 'contract_parties'],
]);

echo "Contract: {$contract->title}\n";
echo "Number: {$contract->number}\n";
echo "Category: {$contract->category}\n";
echo "Direction: {$contract->direction}\n";
echo "Source: {$contract->source}\n";
echo "Status: {$contract->contract_status?->data->title_lang_map['en']}\n";
echo "Issued: {$contract->issued_at}\n";

if ($contract->ends_at) {
    echo "Ends: {$contract->ends_at}\n";
}

if ($contract->signed_by_all_parties_at) {
    echo "Fully signed: {$contract->signed_by_all_parties_at}\n";
}
```

## Updating a Contract

An internal `core` contract takes its `organization_contract_prefix_id` with every update, even one that changes only
the title. Any other contract must not send it. Either mistake is a `422`. The examples here update an internal `core`
contract.

```php
<?php

$contract = $client->contracts->update('org_cont_xxx', [
    'organization_contract_prefix_id' => 'org_cont_pfx_xxx',
    'title' => 'Updated Service Agreement',
    'ends_at' => '2028-02-04T00:00:00Z',
    'organization_contract_status_id' => 'org_cont_stat_review_xxx',
]);
```

### Update Chapters

```php
<?php

$contract = $client->contracts->update('org_cont_xxx', [
    'organization_contract_prefix_id' => 'org_cont_pfx_xxx',
    'chapters' => [
        [
            'id' => 'org_cont_chap_xxx', // Update existing
            'content' => '<p>Updated content for this section.</p>',
        ],
        [
            // Add new chapter
            'title' => 'New Section',
            'content' => '<p>New content.</p>',
            'order' => 5,
        ],
    ],
]);
```

## Contract Statuses

### List Statuses

```php
<?php

$statuses = $client->contractStatuses->list();

foreach ($statuses as $status) {
    echo "{$status->title_lang_map['en']} ({$status->contract_state}, order: {$status->order})\n";
}
```

### Create Custom Status

```php
<?php

$status = $client->contractStatuses->create([
    'title_lang_map' => ['en' => 'Under Review'],
    'description_lang_map' => ['en' => 'Waiting on the other party to review'],
    'contract_state' => 'action_required',
    'direction' => 'any',
    'rgba_color_code' => '255, 165, 0, 1',
]);
```

### Reorder Statuses

```php
<?php

// Every status of the organization, in the new order
$statuses = $client->contractStatuses->reorder([
    'organization_contract_status_ids' => ['org_cont_stat_draft_xxx', 'org_cont_stat_sent_xxx', 'org_cont_stat_active_xxx'],
]);

foreach ($statuses as $status) {
    echo "{$status->id}: {$status->order}\n";
}
```

Name every status that has a place in the order, each once: a list that leaves one out is a `422`. The
answer is the list of the statuses; read `order` for their places. It takes the includes of
`contractStatuses`.

### Change Contract Status

```php
<?php

$contract = $client->contracts->update('org_cont_xxx', [
    'organization_contract_prefix_id' => 'org_cont_pfx_xxx',
    'organization_contract_status_id' => 'org_cont_stat_active_xxx',
    'include' => ['contract_status'],
]);

echo "New status: {$contract->contract_status->data->title_lang_map['en']}\n";
```

## E-Signatures

### Request a Signature

A signature belongs to one party of the contract, and a party has one: asking for a second answers `422`. Who
signs, where they are written to and their place in the order are fields of the [party](#party-fields).

```php
<?php

use Enlivy\Enums\Contract\SignatureSignSessionConfirmationTypes;

$contract = $client->contracts->retrieve('org_cont_xxx', ['include' => ['contract_parties']]);

foreach ($contract->contract_parties->data as $party) {
    if (!$party->is_signature_required) {
        continue;
    }

    $signature = $client->contractSignatures->create([
        'organization_contract_id' => $contract->id,
        'organization_contract_party_id' => $party->id,
        'sign_session_required_confirmations' => [SignatureSignSessionConfirmationTypes::EMAIL->value], // optional
        'expires_at' => gmdate('Y-m-d\TH:i:s\Z', strtotime('+30 days')), // optional
    ]);

    echo "{$party->first_name} {$party->last_name}: {$signature->status}\n"; // pending
}
```

Creating it writes to nobody: [send the invitation](#send-signing-invitation) next.

### Signing Evidence

Alongside the `evidence_*` blocks, a signature can carry `signature_events_log`: the ordered trail
of what the signer did while signing, which is what makes the evidence reconstructable later.

Send it as an array of entries:

```php
$client->contractSignatures->update('org_cont_sig_xxx', [
    'signature_events_log' => [
        ['event' => 'document_opened', 'event_label' => 'Document opened', 'timestamp' => '2026-08-05T09:14:02.113Z'],
        ['event' => 'terms_scrolled', 'event_label' => 'Scrolled to end', 'timestamp' => '2026-08-05T09:16:41.008Z'],
        ['event' => 'signature_drawn', 'event_label' => 'Signature drawn', 'timestamp' => '2026-08-05T09:17:12.550Z'],
    ],
]);
```

`event`, `event_label` and `timestamp` are all required on every entry. If your signing surface
already writes its own trail, upload it as a file instead: `txt`, `md`, `json` or `csv`.

### List Signatures for Contract

```php
<?php

$signatures = $client->contractSignatures->list([
    'organization_contract_id' => 'org_cont_xxx',
]);

foreach ($signatures as $sig) {
    echo "{$sig->organization_contract_party_id}: {$sig->status}\n"; // pending, sent, completed, expired or void
}
```

### Send Signing Invitation

Send an email or SMS invitation to the party, at its `contact_email_address` or `contact_phone_number`. **With neither, the
call still answers ok and sets `sent`, and nobody is contacted**: check the party first. A signature is sent once, while
it is `pending`:

```php
<?php

// By email, or by SMS to a party with no email address
$client->contractSignatures->send('org_cont_sig_xxx');

// Or name the channel, with a message of your own
$client->contractSignatures->send('org_cont_sig_xxx', [
    'method' => 'email', // 'email' or 'sms'
    'message' => 'Please sign the attached contract at your earliest convenience.',
]);
```

### Check Signature Status

```php
<?php

$signature = $client->contractSignatures->retrieve('org_cont_sig_xxx');

echo $signature->is_signed ? "Signed\n" : "Not signed yet: {$signature->status}\n";
```

## Downloading Contract PDF

```php
<?php

// Download as PDF
$pdf = $client->contracts->download('org_cont_xxx');

// Save to file
file_put_contents('contract.pdf', $pdf);
```

## Contract Prefixes

### List Prefixes

```php
<?php

// The organization's default. Null when none is chosen
$prefixId = $client->settings->retrieve('default_organization_contract_prefix_id')->data;

$prefixes = $client->contractPrefixes->list();

foreach ($prefixes as $prefix) {
    echo "{$prefix->name}: {$prefix->alias} (next: {$prefix->current_number})\n";
}
```

### Create Prefix

```php
<?php

$prefix = $client->contractPrefixes->create([
    'name' => 'NDA Contracts',
    'alias' => 'NDA',
    'current_number' => 1, // the number the next contract takes
]);
```

`contracts->create()` takes no default by itself: read it and send it. The defaults of invoices are in
[Working with Invoice Prefixes](invoices.md#working-with-invoice-prefixes).

## Contract Connections

Everything that references a contract, in one paginated feed: proposals, invoices, receipts,
payslips, billing schedules, scheduled payments and amendment contracts.

Cancelling a contract deliberately leaves those running, so this is what to review before deciding
what to close by hand:

```php
<?php

$connections = $client->contracts->connections('org_cont_xxx');

foreach ($connections as $connection) {
    $record = $connection->item->data; // the invoice, the receipt or the proposal itself, with its own fields
    echo "{$connection->entity} {$record->id}: {$connection->liveness}\n";
}
```

Narrow it to the kinds you care about:

```php
$invoicesAndReceipts = $client->contracts->connections('org_cont_xxx', [
    'entity' => ['invoice', 'receipt'],
    'limit' => 50,
]);
```

Accepted `entity` values: `proposal`, `invoice`, `receipt`, `payslip`, `billing_schedule`,
`billing_scheduled_payment`, `contract`. Each row has the `id` and `entity` of a record that names the contract, its
`liveness` (`live`, `historical` or `trashed`) and the record under `item`, as its own service answers it: an invoice
has a `total`, and an amendment has a `title`.

## Deleting a Contract

```php
<?php

$client->contracts->delete('org_cont_xxx'); // answers {"status": "ok"}
```

## Restoring a Contract

```php
<?php

$client->contracts->restore('org_cont_xxx'); // a status too: read the record with retrieve()
```

## Field Reference

### Required Fields

| Field | Description |
|-------|-------------|
| `title` | Contract title |
| `organization_sender_user_id` | Sender party user ID |
| `organization_receiver_user_id` | Receiver party user ID |
| `organization_contract_status_id` | Status ID |
| `category` | core, amendment, addenda, supplement |
| `direction` | inbound or outbound |
| `issued_at` | Issue date |

### Optional Fields

| Field | Description |
|-------|-------------|
| `locale` | Contract locale (defaults to organization locale). Must be an active locale in the organization. |

### Read-Only Fields

| Field | Description |
|-------|-------------|
| `content_locked_at` | When the contract's content was frozen; `null` while it can still be edited |

A contract's body is locked once it has been signed, so that what was agreed cannot drift from what
was signed. Treat a non-null `content_locked_at` as "edits to the content will be rejected" rather
than testing signature state yourself.

Each signature records `signed_document_hash`: a digest of the exact document that party signed.
Two signatures on the same contract carrying different hashes means the content changed between
them, which is the question the hash exists to answer.

### Conditional Required Fields

| Field | Condition |
|-------|-----------|
| `number` | Required for `source: uploaded` |
| `organization_contract_prefix_id` | Required for `source: internal` + `category: core` |
| `organization_contract_id` | Required for amendment, addenda, supplement categories |

### Party Fields

| Field | Description |
|-------|-------------|
| `party_type` | `organization` or `individual` (required) |
| `party_country_code` | Country code (required) |
| `first_name` | First name (required) |
| `last_name` | Last name (required) |
| `organization_name` | Company name (required if party_type: organization) |
| `organization_type` | Company type (required if party_type: organization) |
| `organization_user_id` | Link to org user (optional) |
| `contact_email_address` | Email for signing (optional) |
| `appears_as_party` | Show in contract document |
| `is_signature_required` | Require signature |
| `order` | Display/signing order |
| `referenced_as_within_document` | How party is referenced in text |

## Complete Example: Contract Workflow

```php
<?php

use Enlivy\Enlivy;
use Enlivy\EnlivyClient;
use Enlivy\Exception\ValidationException;

Enlivy::setApiKey('1|your_token');
Enlivy::setOrganizationId('org_xxx');

$client = new EnlivyClient();

try {
    // 1. Find the statuses
    $statuses = $client->contractStatuses->list();
    $byState = [];

    foreach ($statuses as $status) {
        $byState[$status->contract_state] ??= $status->id;
    }

    $draftStatusId = $byState['draft'] ?? 'org_cont_stat_draft_xxx';

    // 2. Get prefix
    $prefixes = $client->contractPrefixes->list();
    $prefix = $prefixes->data[0] ?? $client->contractPrefixes->create([
        'name' => 'Service Agreements',
        'alias' => 'SA',
        'current_number' => 1,
    ]);

    // 3. Create the contract
    $contract = $client->contracts->create([
        'title' => 'Software Development Agreement',
        'organization_sender_user_id' => 'org_user_company_xxx',
        'organization_receiver_user_id' => 'org_user_client_xxx',
        'organization_contract_status_id' => $draftStatusId,
        'organization_contract_prefix_id' => $prefix->id,
        'category' => 'core',
        'direction' => 'outbound',
        'source' => 'internal',
        'issued_at' => gmdate('Y-m-d\TH:i:s\Z'),
        'ends_at' => gmdate('Y-m-d\TH:i:s\Z', strtotime('+1 year')),

        'content_introduction' => 'This Agreement is entered into by and between the parties identified below.',

        'chapters' => [
            [
                'title' => 'Services',
                'content' => '<p>Provider will deliver custom software development services.</p>',
                'order' => 1,
            ],
            [
                'title' => 'Payment',
                'content' => '<p>Client agrees to pay EUR 50,000 for the services.</p>',
                'order' => 2,
            ],
            [
                'title' => 'Term',
                'content' => '<p>This agreement is effective for 12 months.</p>',
                'order' => 3,
            ],
        ],

        'parties' => [
            [
                'organization_user_id' => 'org_user_company_xxx',
                'party_type' => 'organization',
                'party_country_code' => 'RO',
                'first_name' => 'CEO',
                'last_name' => 'Name',
                'organization_name' => 'Our Company SRL',
                'organization_type' => 'SRL',
                'contact_email_address' => 'ceo@example.com',
                'appears_as_party' => true,
                'is_signature_required' => true,
                'order' => 1,
                'referenced_as_within_document' => 'Provider',
            ],
            [
                'organization_user_id' => 'org_user_client_xxx',
                'party_type' => 'organization',
                'party_country_code' => 'US',
                'first_name' => 'Client',
                'last_name' => 'Representative',
                'organization_name' => 'Client Corp',
                'organization_type' => 'LLC',
                'contact_email_address' => 'client@example.com',
                'appears_as_party' => true,
                'is_signature_required' => true,
                'order' => 2,
                'referenced_as_within_document' => 'Client',
            ],
        ],
        'include' => ['contract_parties'],
    ]);

    echo "Contract created: {$contract->id}\n";
    echo "Number: {$contract->number}\n";

    // 4. Read it before anybody is asked to sign
    file_put_contents("contract-{$contract->number}.pdf", $client->contracts->download($contract->id));

    // 5. It is right: invite each party to sign
    foreach ($contract->contract_parties->data as $party) {
        $signature = $client->contractSignatures->create([
            'organization_contract_id' => $contract->id,
            'organization_contract_party_id' => $party->id,
        ]);
        $client->contractSignatures->send($signature->id);
    }

    echo "Signature requests sent!\n";

} catch (ValidationException $e) {
    echo "Error: {$e->getMessage()}\n";
    print_r($e->errors());
}
```

The parties sign in their own time. When the event `contract.all_parties_signed` arrives, or from a job of yours, move
the contract on. Only a status that waits for signatures and names the status after it does this by itself:

```php
<?php

$contract = $client->contracts->retrieve('org_cont_xxx');

if ($contract->signed_by_all_parties_at) {
    $client->contracts->update($contract->id, [
        'organization_contract_prefix_id' => $contract->organization_contract_prefix_id,
        'organization_contract_status_id' => 'org_cont_stat_active_xxx',
    ]);
}
```

## Related

- [Organization Users](users.md) - Create contract parties
- [Proposals](proposals.md) - Create proposals before contracts
- [Invoices](invoices.md) - Invoice based on contract terms
