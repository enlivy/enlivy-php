# Organization Users

Organization Users represent people and companies within your organization. They can be:
- **Internal users**: Employees, team members
- **External users**: Customers, clients, vendors

This is the entity you use when you need to invoice someone.

## Key Concepts

### OrganizationUser vs Prospect

| Entity | Purpose | Can Be Invoiced? |
|--------|---------|------------------|
| **OrganizationUser** | Actual person/company in your system | Yes (with proper role) |
| **Prospect** | Sales lead in your pipeline | No, link them first |

### User Roles

User roles determine what an organization user can do:

| Role Flag | Meaning |
|-----------|---------|
| `can_be_invoiced` | User can receive invoices (customer) |
| `can_be_invoicing` | User can send invoices (sender identity) |
| `can_use_backoffice` | User can access the backoffice |
| `has_full_backoffice_access` | Role holds every ability, present and future |
| `can_be_payrolled` | User can receive payslips |
| `is_business_entity` | The role is for companies (vs people) |

#### Full Back-Office Access

`has_full_backoffice_access` is a standing grant rather than a saved list, so a role
carrying it picks up abilities added in later releases without being edited.

```php
$admin = $client->userRoles->create([
    'name' => 'Administrator',
    'alias' => 'administrator',
    'can_use_backoffice' => true,
    'has_full_backoffice_access' => true,
]);
```

Three rules follow from it being a grant, all enforced server-side:

- It requires `can_use_backoffice`. Sending it without, or switching
  `can_use_backoffice` off on a role that already has it, is a 422.
- Only the organization owner and platform administrators may **grant** it.
  Anyone who may edit roles can take it away, and can re-save a role that
  already has it.
- `$client->userRoleAbilities->sync()` is rejected for such a role. There is
  nothing to store; the abilities it would write would never be read.

Abilities are addressed by **name**, and the endpoints answer with a plain list
rather than a paginated resource:

```php
$abilities = $client->userRoleAbilities->list('org_userrole_xxx');

foreach ($abilities->toArray() as $row) {
    echo $row['ability'] . "\n";
}

$client->userRoleAbilities->sync('org_userrole_xxx', [
    'abilities' => ['invoices.manage', 'products.manage'],
]);

$client->userRoleAbilities->delete('org_userrole_xxx', [
    'abilities' => ['products.manage'],
]);
```

Listing reports what the role **answers**, not what it stores, so a full-access
role returns the whole ability list rather than an empty set. Those stand-in
entries carry `id => null` because no row backs them, which is also why removal
addresses abilities by name.

### Kind and Parent

`kind` says what a contact is (`Enlivy\Enums\User\Kinds`), and `parent_organization_user_id` whom it
sits under:

| Kind | What it is | Sits under |
|------|------------|------------|
| `individual` | A person | A company, or nobody |
| `organization` | A company | Nobody |
| `agent` | An assistant that works through API keys, never signs in and is never emailed | A company, a person or another agent, always |

```php
<?php

use Enlivy\Enums\User\Kinds;

// A person at a company
$person = $client->organizationUsers->create([
    'organization_user_role_id' => 'org_userrole_xxx',
    'kind' => Kinds::INDIVIDUAL->value,
    'parent_organization_user_id' => 'org_user_company_xxx',
    'first_name' => 'John',
    'last_name' => 'Doe',
    'country_code' => 'RO',
]);

// Everyone right under the company
$people = $client->organizationUsers->list([
    'kind' => Kinds::INDIVIDUAL->value,
    'parent_organization_user_id' => 'org_user_company_xxx',
]);

$person = $client->organizationUsers->retrieve($person->id, ['include' => 'parent_organization_user']);
```

- Leave `kind` out and the role suggests it: `organization` where the role's `is_business_entity` is
  true, `individual` otherwise.
- A role's `is_business_entity` cannot change while a contact holds the role, the trash included.
- A contact with others under it keeps its kind.
- An agent is created, moved and given its role by the organization's owner alone, needs a role that
  opens the backoffice, stays an agent, and is no customer, supplier, employee or signer. Its API keys
  are issued in the Enlivy app: the endpoints that manage them accept only a dashboard sign-in.
- A contact with a live agent right under it is not deleted: `409` `organization_user_in_use`.
- The customer portal does not serve `kind` or `parent_organization_user_id`.

### Business Entity vs Individual

`is_business_entity` on a contact is read only and true when its `kind` is `organization`.

This affects:

1. **Its fields.** `create()` requires the role, `country_code`, and the names marked below; the rest can come later. A
   checkout, a portal purchase and a proposal's billing schedule ask for everything marked, and for `address_line_1` and
   `address_city`:

   | Field | Individual (`false`) | Business (`true`) |
   |-------|---------------------|-------------------|
   | `first_name` | Required | Optional |
   | `last_name` | Required | Optional |
   | `name` | Optional | Required |
   | `organization_type` | Not needed | To be billed there |
   | `organization_information` | Not needed | To be billed there |

   `organization_information` is checked once `organization_type` is sent. It needs only the fields its country's schema marks
   `required_for_contact`; read them with `$client->frontend->informationSchema('RO')`
   (`GET /frontend/information-schema/{country}`). The keys are the country's own: a Romanian
   company takes `cui` (required), `j` (the trade register number) and `eu_vat`. Register numbers a company prints on its own documents may be left out of a contact's
   record, and stay required on the organization's own profile.
   An update replaces the whole object, so send every key you keep.

2. **UI display**: use `is_business_entity` to decide what to show:

```php
$user = $client->organizationUsers->retrieve('org_user_xxx');

if ($user->is_business_entity) {
    echo "Company: {$user->name}\n";
    echo "Type: {$user->organization_type}\n";
} else {
    echo "Name: {$user->first_name} {$user->last_name}\n";
}
```

### Avatar

Each user has an `avatar_url` in the API response. The URL is resolved in this order:

1. **Uploaded avatar**: if the user has a custom avatar (512×512 JPEG)
2. **Gravatar**: if the user has an email, falls back to `gravatar.com` with the `mp` (mystery person) default
3. **`null`**: no email and no uploaded avatar

To upload an avatar, pass a `CURLFile` in the create or update params:

```php
// Upload avatar on create
$user = $client->organizationUsers->create([
    'organization_user_role_id' => 'org_userrole_xxx',
    'first_name' => 'John',
    'last_name' => 'Doe',
    'country_code' => 'RO',
    'avatar' => new \CURLFile('/path/to/photo.jpg', 'image/jpeg', 'avatar.jpg'),
]);

echo $user->avatar_url; // https://storage.enlivy.com/.../org_user_xxx.jpg

// Upload avatar on update
$user = $client->organizationUsers->update('org_user_xxx', [
    'avatar' => new \CURLFile('/path/to/new-photo.png', 'image/png', 'avatar.png'),
]);

// Remove avatar (set to null: reverts to Gravatar fallback)
$user = $client->organizationUsers->update('org_user_xxx', [
    'avatar' => null,
]);
```

Accepted formats: JPEG, PNG, GIF, WebP. Max size: 10 MB. The API processes the image to 512×512 JPEG.

> **Note:** When sending a `CURLFile`, the SDK automatically switches from JSON to multipart form data. All other fields in the same request are sent as form fields.

## Creating a Customer

### Step 1: Get or Create a Customer Role

```php
<?php

use Enlivy\EnlivyClient;

$client = new EnlivyClient([
    'api_key' => '1|your_token',
    'organization_id' => 'org_xxx',
]);

// Find an existing customer role, for individuals
$roles = $client->userRoles->list(['limit' => 50]);
$customerRoles = array_filter($roles->data, fn ($role) => $role->can_be_invoiced && !$role->is_business_entity);

$customerRole = reset($customerRoles) ?: null;

// Or create a new role
if (!$customerRole) {
    $customerRole = $client->userRoles->create([
        'name' => 'Customer',
        'alias' => 'customer',
        'can_be_invoiced' => true,
        'can_be_invoicing' => false,
        'is_business_entity' => false,
    ]);
}
```

### Step 2: Create Individual Customer

```php
<?php

$customer = $client->organizationUsers->create([
    // Required fields
    'organization_user_role_id' => 'org_userrole_xxx',
    'country_code' => 'RO',

    // Required for individual (non-business) role
    'first_name' => 'John',
    'last_name' => 'Doe',

    // Contact info (optional)
    'email' => 'john.doe@example.com',
    'phone_number' => '712345678',
    'phone_number_country_code' => 'RO',

    // Address fields (optional)
    'address_line_1' => 'Strada Principala 123',
    'address_line_2' => 'Apt 4B',
    'address_city' => 'Bucuresti',
    'address_county' => 'Sector 1',
    'address_zip_code' => '010001',
    'address_iso_3166' => 'RO-B', // ISO 3166-2 subdivision code

    // Optional settings
    'locale' => 'ro',
    'timezone' => 'Europe/Bucharest',
    'birthdate' => '1990-05-15',
]);

echo "Created customer: {$customer->id}\n";
echo "Full name: {$customer->first_name} {$customer->last_name}\n";
```

### Step 3: Create Business Customer

```php
<?php

// First, get or create a business role
$roles = $client->userRoles->list(['limit' => 50]);
$businessRoles = array_filter($roles->data, fn ($role) => $role->can_be_invoiced && $role->is_business_entity);

$businessRole = reset($businessRoles) ?: $client->userRoles->create([
    'name' => 'Business Customer',
    'alias' => 'business_customer',
    'can_be_invoiced' => true,
    'can_be_invoicing' => false,
    'is_business_entity' => true,
]);

// Create the business customer
$company = $client->organizationUsers->create([
    // Required fields
    'organization_user_role_id' => $businessRole->id,
    'country_code' => 'RO',

    // Required for business entity role
    'name' => 'Acme Corporation SRL',

    // Business details
    'organization_type' => 'SRL', // Company type (SRL, SA, PFA, etc.)

    // Organization-specific information (JSON object with tax IDs, registration numbers)
    'organization_information' => [
        'cui' => '12345678',              // Tax ID (CUI in Romania)
        'j' => 'J40/1234/2020',           // Trade register number
        'eu_vat' => 'RO12345678',         // EU VAT number if registered
    ],

    // Contact info
    'email' => 'billing@acme.ro',
    'phone_number' => '212345678',
    'phone_number_country_code' => 'RO',

    // Registered address
    'address_line_1' => 'Bulevardul Unirii 100',
    'address_city' => 'Bucuresti',
    'address_county' => 'Sector 3',
    'address_zip_code' => '030167',
    'address_iso_3166' => 'RO-B',

    // Optional settings
    'locale' => 'ro',
    'timezone' => 'Europe/Bucharest',
]);

echo "Created company: {$company->name}\n";
```

### Customer with Bank Account Details

```php
<?php

$customer = $client->organizationUsers->create([
    'organization_user_role_id' => 'org_userrole_business_xxx',
    'country_code' => 'RO',
    'name' => 'Supplier Company SRL',
    'organization_type' => 'SRL',
    'organization_information' => ['cui' => '87654321'],

    'email' => 'finance@supplier.ro',
]);

$client->userBankAccounts->create($customer->id, [
    'type' => 'standard', // standard, paypal or stripe
    'bank_name' => 'Banca Transilvania',
    'currency' => 'RON',
    'country_code' => 'RO',
    'address' => 'Str. George Baritiu 8, Cluj-Napoca',
    'information' => [
        'iban' => 'RO49AAAA1B31007593840000',
        'bic' => 'BTRLRO22', // optional
    ],
    'is_primary' => true,
]);
```

### Customer with Stripe Integration

```php
<?php

$customer = $client->organizationUsers->create([
    'organization_user_role_id' => 'org_userrole_xxx',
    'country_code' => 'US',
    'first_name' => 'Jane',
    'last_name' => 'Smith',
    'email' => 'jane.smith@example.com',

    // Link to Stripe customer (optional)
    'payment_stripe_customer_id' => 'cus_xxx',
    'payment_stripe_customer_ids' => ['cus_xxx'], // all of them, the one above included
]);
```

## Listing Customers

### Basic List

```php
<?php

$users = $client->organizationUsers->list();

foreach ($users as $user) {
    $name = $user->name ?? "{$user->first_name} {$user->last_name}";
    echo "- {$name} ({$user->email})\n";
}
```

### With Pagination

```php
<?php

$users = $client->organizationUsers->list([
    'page' => 1,
    'limit' => 25,
]);

echo "Total: {$users->getTotalCount()}\n";
echo "Page {$users->getCurrentPage()} of {$users->getTotalPages()}\n";

// Every user of every page, this one included
foreach ($users->autoPagingIterator() as $user) {
    echo "{$user->email}\n";
}
```

### Filtering

```php
<?php

// Customers only (can be invoiced)
$customers = $client->organizationUsers->list([
    'can_be_invoiced' => true,
]);

// Search by email
$users = $client->organizationUsers->list([
    'email' => 'john@example.com',
]);

// Companies only
$companies = $client->organizationUsers->list([
    'kind' => 'organization',
]);
```

### With Related Data

```php
<?php

$users = $client->organizationUsers->list([
    'include' => ['user_role', 'tag_ids'],
]);

foreach ($users as $user) {
    echo "User: {$user->email}\n";
    echo "Role: {$user->user_role?->data->name}\n";
    echo "  Address: {$user->address_line_1}, {$user->address_city}\n";
}
```

## Retrieving a Customer

```php
<?php

$customer = $client->organizationUsers->retrieve('org_user_xxx', [
    'include' => ['user_role'],
]);

// Display based on whether it's business or individual
if ($customer->is_business_entity) {
    echo "Company: {$customer->name}\n";
    echo "Type: {$customer->organization_type}\n";
    if (isset($customer->organization_information['cui'])) {
        echo "Tax ID: {$customer->organization_information['cui']}\n";
    }
} else {
    echo "Name: {$customer->first_name} {$customer->last_name}\n";
}

echo "Email: {$customer->email}\n";
echo "Role: {$customer->user_role?->data->name}\n";
```

## Updating a Customer

```php
<?php

$customer = $client->organizationUsers->update('org_user_xxx', [
    'email' => 'newemail@example.com',
    'phone_number' => '799999999',
    'address_line_1' => 'New Street 456',
]);

echo "Updated: {$customer->email}\n";
```

### Update Organization Information

```php
<?php

$company = $client->organizationUsers->update('org_user_xxx', [
    'organization_information' => [
        'cui' => '87654321',
        'j' => 'J40/5678/2024',
        'eu_vat' => 'RO87654321',
    ],
]);
```

## Deleting a Customer

```php
<?php

// Soft delete
$client->organizationUsers->delete('org_user_xxx'); // answers {"status": "ok"}
```

A contact in use is refused with `409`: `asset_in_use` while they hold assets, `bank_account_in_use` while one
of your bank or cash accounts names them as its holder, and `organization_user_in_use` while an agent sits under them.

## Restoring a Deleted Customer

```php
<?php

$client->organizationUsers->restore('org_user_xxx'); // a status too: read the record with retrieve()
```

## Customer Activity

View activity history for a customer:

```php
<?php

$activity = $client->organizationUsers->activity('org_user_xxx', [
    'limit' => 50,
]);

foreach ($activity as $record) {
    echo "[{$record->created_at}] {$record->entity} {$record->id}\n"; // such as: organization_invoice org_inv_xxx
}
```

Each row names a record that concerns the customer: `entity` is its kind (`organization_invoice`,
`organization_receipt`, `organization_payslip`, `organization_contract`, `organization_report` or
`organization_task`) and `id` what its own service
retrieves. `types`, an array, keeps some kinds, and the `created_at` and `updated_at` ranges (`_from` / `_to`) narrow it.

## Reports Overview

The reports written by and for a person, one row per schema and role: `author` for the reports they
filed, `recipient` for the ones written for them (`Enums\Report\Roles`). `role` keeps one side;
`organization_report_schema_id`, `organization_project_id` (each an array, also for one id) and the `report_date`, `created_at` and
`updated_at` ranges (`_from` / `_to`) narrow it.

```php
<?php

$overview = $client->organizationUsers->reportsOverview('org_user_xxx', ['role' => 'recipient']);
```

## Customer Summary

The counts and totals a customer's record page shows, in one call:

```php
<?php

$summary = $client->organizationUsers->summaryOverview('org_user_xxx');

echo $summary->documents['invoice']['received'];
foreach ($summary->money ?? [] as $row) {
    echo "{$row['currency']}: {$row['receivable_open']} open\n";
}
```

| Section | Holds |
|---------|-------|
| `documents` | `received` and `sent` counts for each of `invoice`, `receipt`, `billing_schedule`, `contract`, `payslip` |
| `money` | One row per currency, amounts as text with six decimals (`"1190.000000"`): for each side (`receivable`, `payable`) `_open`, `_open_count`, `_overdue`, `_overdue_count` and `_oldest_overdue_due_at`; and `invoiced_` and `billed_` for `this_month`, `last_month_to_date`, `this_year`, `last_year_to_date` and `last_year` |
| `periods` | The `from` and `to` of each window `money` counts in (`month`, `last_month_to_date`, `year`, `last_year_to_date`, `last_year`), in the organization's time zone |
| `year` | The same as `periods.year` |
| `proposals` | `live`: proposals to this customer still open |
| `helpdesk` | `conversations` and `open_conversations` with this contact |
| `reports` | `as_author`, the reports they filed, `as_recipient`, the ones written for them, and the two added up in `total` |
| `card` | Counts of `addresses`, `bank_accounts` and `payment_methods` |
| `activity` | `total` entries in the customer's activity |
| `last_activity_at` | When the latest activity happened, or null |

A section the caller may not open is left out, not zeroed: `documents` holds only the kinds the
caller may view, `money`, `periods` and `year` need invoice access, and `proposals`, `helpdesk` and `reports`
need their own module.

## Customer Recap

Email a person the recap of a period: what happened week by week, their active subscriptions and what
waits for them in the Customer Portal. It shows exactly what their portal shows them, so a record their
portal keeps from them never appears. Without a period it covers last calendar month in the
organization's timezone; a chosen period is `Y-m-d` and at most 92 days. It goes to the person's own
address unless `send_to` is given.

```php
<?php

$client->organizationUsers->recapEmail('org_user_xxx');

$client->organizationUsers->recapEmail('org_user_xxx', [
    'period_from' => '2026-09-01',
    'period_to' => '2026-09-30',
    'send_to' => 'client@example.com',
    'cc' => ['accounts@example.com'],
]);
```

It needs a connected email account, `409` `email_sending_not_connected` without one: see
[Is an email account connected?](invoices.md#is-an-email-account-connected). Recaps keep no send history.

## Email Notifications

Which emails about the organization's work a person receives, each on until they turn it off. Only the
person themselves reads and changes them, with their own API key or an app they connected. A contact
with no account, and an agent, have none (`403`).

```php
<?php

use Enlivy\Enums\User\EmailNotifications;

$emails = $client->organizationUsers->emailNotifications('org_user_xxx');
$emails->weekly_recap; // true

// Only the emails sent change; the answer holds all of them
$client->organizationUsers->updateEmailNotifications('org_user_xxx', [
    EmailNotifications::WEEKLY_RECAP->value => false,
    EmailNotifications::TASKS_DUE_DIGEST->value => false,
]);
```

| Email | Sent |
|-------|------|
| `weekly_recap` | On Monday, in a week when something happened or needs them |
| `task_assigned` | When someone gives them a task |
| `task_completed` | When someone else completes a task they are on |
| `tasks_due_digest` | In the morning, with their tasks that are overdue, due today or on records that have closed |
| `proposal_viewed` | When the customer opens a proposal of theirs for the first time |
| `proposal_accepted` | When the customer accepts a proposal of theirs |
| `proposal_rejected` | When the customer declines a proposal of theirs |
| `proposal_expired` | When the customer accepted a proposal of theirs but did not pay in time |
| `proposal_contract_generated` | When a contract is generated from a proposal of theirs |

The caller's own contact in an organization is the include `own_organization_user_id` on
`organizations`.

## Portal Access

What a person may do in the customer portal, flattened from every grant that reaches them. See
[Portal Access](portal-access.md).

```php
<?php

$access = $client->organizationUsers->access('org_user_xxx');

foreach ($access->access as $row) {
    echo "{$row['resource_type']}.{$row['ability']}\n";
    print_r($row['granted_by']); // the grants that give this right
}
```

Each row names in `granted_by` the grants behind the right, so an admin sees what to change to take
it away.

## Change History

Organization users carry an event trail, a read-only audit history of what changed on the record,
when, and who did it:

```php
$trail = $client->organizationUsers->eventTrails([
    'include' => 'changes,actor_organization_user',
]);

$entry = $client->organizationUsers->retrieveEventTrail('org_evt_xxx', [
    'include' => 'changes',
]);
```

This is the same surface invoices, receipts and billing schedules expose: see
[Event Trails](event-trails.md) for filters, event types and the field-level change shape. It is
distinct from `activity()` above, which reports what the user did rather than what was done to their
record.

## Tagging Customers

```php
<?php

// The id of a tag that exists: see tags.md to find or create one. One the record already has is a 422
$client->organizationUsers->addTag('org_user_xxx', 'org_tag_xxx');

$client->organizationUsers->removeTag('org_user_xxx', 'org_tag_xxx');
```

See [Tags](tags.md).

## Managing Addresses

Customers can have multiple addresses (billing, shipping, etc.):

```php
<?php

// Add an address
$address = $client->userAddresses->create('org_user_xxx', [
    'name' => 'Shipping',
    'address_line_1' => 'Warehouse Street 789',
    'address_city' => 'Cluj-Napoca',
    'address_county' => 'Cluj',
    'address_zip_code' => '400000',
    'country_code' => 'RO',
    'address_iso_3166' => 'RO-CJ',
]);

// List addresses
$addresses = $client->userAddresses->list('org_user_xxx');
```

## Identity Documents

A person's identity is kept as documents, one record each: a `national_identifier`, an
`identity_card` or a `passport` (`Enlivy\Enums\User\IdentityDocumentKinds`), issued by a country.
A contact carries no identity map of its own; sending `information` with a value on a contact is
refused with `422`. A company states its numbers in `organization_information` and holds no identity
document.

Which fields a kind takes in a country, and whether it takes dates, is read from
`$client->frontend->informationSchema('RO')` under `identity_documents`. The values go in
`information`; the days go in `issued_on` and `expiration_date` (`Y-m-d`), which a
`national_identifier` never takes.

```php
<?php

use Enlivy\Enums\User\IdentityDocumentKinds;

$card = $client->userIdentityDocuments->create('org_user_xxx', [
    'kind' => IdentityDocumentKinds::IDENTITY_CARD->value,
    'country_code' => 'RO',
    'information' => [
        'nid_serial' => 'XX',
        'nid_number' => '000000',
        'nid_issued_by' => 'Example authority',
    ],
    'issued_on' => '2020-01-01',
    'expiration_date' => '2030-01-01',
]);

// The current documents only
$documents = $client->userIdentityDocuments->list('org_user_xxx', ['is_current' => true]);

// Or with the contact
$customer = $client->organizationUsers->retrieve('org_user_xxx', [
    'include' => ['identity_documents'],
]);

// Correct the document in place; kind and country_code cannot change
$client->userIdentityDocuments->update('org_user_xxx', $card->id, [
    'expiration_date' => '2031-01-01',
]);

$client->userIdentityDocuments->delete('org_user_xxx', $card->id);
$client->userIdentityDocuments->restore('org_user_xxx', $card->id);
```

- A new document of the same kind and country replaces the older one, which stays as history:
  `is_current` is true only on the one in force. `is_expired` and `is_complete` are the API's answer;
  read them rather than computing them again.
- `create()` answers `201` with a new document, or `200` with the current one when it already holds
  the values sent.
- The include `identity_documents` on a contact answers its current documents.
- Filters on `list()`: `kind`, `country_code`, `is_current`.
- A customer reads and adds their own documents through the portal:
  `$portal->profile->identityDocuments()` and `$portal->profile->createIdentityDocument([...])`. A
  correction there is a new document; the portal neither edits nor removes one.

## Field Reference

### Required Fields

| Field | Individual | Business | Description |
|-------|------------|----------|-------------|
| `organization_user_role_id` | Yes | Yes | Role ID from userRoles |
| `country_code` | Yes | Yes | ISO 3166-1 alpha-2 code |
| `first_name` | Yes | No | First name (non-business) |
| `last_name` | Yes | No | Last name (non-business) |
| `name` | No | Yes | Company name (business) |

### Read-Only Response Fields

| Field | Type | Description |
|-------|------|-------------|
| `is_business_entity` | bool | Whether `kind` is `organization` |
| `avatar_url` | string\|null | Avatar URL (uploaded image, Gravatar fallback, or null) |

### Optional Fields

| Field | Type | Description |
|-------|------|-------------|
| `kind` | string | `individual`, `organization` or `agent`; the role suggests it when left out |
| `parent_organization_user_id` | string\|null | The contact this one sits under |
| `avatar` | file (CURLFile) | Avatar image (JPEG/PNG/GIF/WebP, max 10 MB). Set to `null` to remove |
| `email` | string | Email address; its domain must exist |
| `phone_number` | string | Phone number, digits alone |
| `phone_number_country_code` | string | Phone country code |
| `address_line_1` | string | Street address line 1 |
| `address_line_2` | string | Street address line 2 |
| `address_city` | string\|null | City |
| `address_county` | string\|null | County/Province |
| `address_state` | string\|null | State |
| `address_zip_code` | string | Postal/ZIP code |
| `address_iso_3166` | string | ISO 3166-2 subdivision code |
| `address_country_code` | string | Country the address is in, when it differs from `country_code` |
| `locale` | string | Language locale (e.g., 'en', 'ro'). Must be one the organization operates in, see below. |
| `timezone` | string\|null | Timezone (e.g., 'Europe/Bucharest') |
| `birthdate` | string | Birth date (YYYY-MM-DD) |
| `birthplace` | string | Place of birth |
| `citizenship` | string | Citizenship, as a 2-letter country code |
| `organization_type` | string | Company type (SRL, SA, etc.) |
| `organization_information` | object | Company info (tax ID, etc.) (JSON) |
| `payment_stripe_customer_id` | string | Primary Stripe customer ID, one of `payment_stripe_customer_ids` |
| `payment_stripe_customer_ids` | array | All linked Stripe customer IDs. Required with `payment_stripe_customer_id` |

Bank accounts are records of their own: see [Bank Accounts](#bank-accounts).

A user's `locale` must be one of the organization's own locales (its `locale` plus its
`locale_list`); anything else is a 422 rather than a silently stored value. Widen the organization's
`locale_list` first if you need a language it does not yet operate in. The same narrowing applies to
a billing package's `locale` and `locale_list`. On update, a user already sitting on a locale the
organization has since dropped may keep it.

`address_country_code` is where the address actually is, which need not be where the person is:
`country_code` stays required of everyone, and `address_country_code` falls back to it when omitted.
`address_iso_3166` is validated against whichever of the two applies.

The whole address block is optional for every organization user, whatever their role says, and
`address_line_1` may be left out or sent as `null`, which clears a stored street.

`birthplace` and `citizenship` sit alongside `birthdate`. They are what a company registry asks for
when a contract has to identify a person by civil-registry data, see
[Contracts: Party Identity](contracts.md#party-identity). Both are writable on the customer-portal
profile lane too.

`address_city`, `address_county`, `address_state` and `timezone` accept `null`: send it to clear a
value that no longer applies. Plenty of countries have no county or state layer at all, so requiring
one made those addresses unstorable. On the organization itself, `address_county`, `address_state`
and `timezone` are clearable the same way.

## Complete Example: Customer Onboarding

```php
<?php

use Enlivy\Enlivy;
use Enlivy\EnlivyClient;
use Enlivy\Exception\ValidationException;

Enlivy::setApiKey('1|your_token');
Enlivy::setOrganizationId('org_xxx');

$client = new EnlivyClient();

try {
    // 1. Get customer role
    $roles = $client->userRoles->list(['limit' => 50]);
    $customerRoles = array_filter($roles->data, fn ($role) => $role->can_be_invoiced && !$role->is_business_entity);
    $customerRole = reset($customerRoles) ?: throw new RuntimeException('Create a customer role first.');

    // 2. Create customer
    $customer = $client->organizationUsers->create([
        'first_name' => 'Maria',
        'last_name' => 'Popescu',
        'email' => 'maria.popescu@example.com',
        'country_code' => 'RO',
        'organization_user_role_id' => $customerRole->id,
        'address_line_1' => 'Strada Florilor 25',
        'address_city' => 'Timisoara',
        'address_county' => 'Timis',
        'address_zip_code' => '300001',
        'address_iso_3166' => 'RO-TM',
        'locale' => 'ro',
        'timezone' => 'Europe/Bucharest',
    ]);

    // 3. Tag it: see tags.md
    $client->organizationUsers->addTag($customer->id, 'org_tag_xxx');

    // 4. Add shipping address
    $shippingAddress = $client->userAddresses->create($customer->id, [
        'name' => 'Shipping',
        'address_line_1' => 'Depozit Central 100',
        'address_city' => 'Timisoara',
        'address_county' => 'Timis',
        'address_zip_code' => '300002',
        'country_code' => 'RO',
        'address_iso_3166' => 'RO-TM',
    ]);

    echo "Customer created successfully!\n";
    echo "ID: {$customer->id}\n";
    echo "Name: {$customer->first_name} {$customer->last_name}\n";
    echo "Email: {$customer->email}\n";

} catch (ValidationException $e) {
    echo "Validation error: {$e->getMessage()}\n";
    print_r($e->errors());
}
```

## Payment Methods

Each organization user can have stored payment methods (used for off-session invoice
charging). All methods are nested under the user ID.

```php
$methods = $client->userPaymentMethods->list('org_user_xxx', [
    'payment_provider' => 'stripe',
    'status' => 'active',
]);

$method = $client->userPaymentMethods->create('org_user_xxx', [
    'payment_provider' => 'stripe',
    'type' => 'card',
    'origin' => 'manual_entry',
    'stripe_data' => [
        'stripe_account_id' => 'acct_xxx',
        'stripe_customer_id' => 'cus_xxx',
        'stripe_payment_method_id' => 'pm_xxx',
    ],
]);

$client->userPaymentMethods->setAsDefault('org_user_xxx', $method->id);
$client->userPaymentMethods->syncFromStripe('org_user_xxx', $method->id);
$client->userPaymentMethods->importFromStripe('org_user_xxx', [
    'stripe_customer_id' => 'cus_xxx',
]);

// Bind a payment method tokenized off-platform (e.g. a Stripe PaymentMethod
// created with Stripe.js using the org's publishable key from $org->integrations)
$bound = $client->userPaymentMethods->bind('org_user_xxx', [
    'payment_provider' => 'stripe',
    'stripe_payment_method_id' => 'pm_xxx',
]);

$client->userPaymentMethods->delete('org_user_xxx', $method->id);
$client->userPaymentMethods->restore('org_user_xxx', $method->id);
```

Deleting a payment method pauses the billing schedules that charge it. When it was the default, the oldest one left becomes
the default.

## Bank Accounts

Organization-user bank accounts live in their own table, nested under the user ID.

```php
$accounts = $client->userBankAccounts->list('org_user_xxx', [
    'is_primary' => true,
]);

$account = $client->userBankAccounts->create('org_user_xxx', [
    'type' => 'standard', // standard, paypal or stripe
    'information' => ['iban' => 'RO49AAAA1B31007593840000'],
    'is_primary' => true,
]);

$client->userBankAccounts->setPrimary('org_user_xxx', $account->id);
$client->userBankAccounts->delete('org_user_xxx', $account->id);
```

Expose them on the user via includes: `primary_bank_account`, `bank_accounts`.

## Next Steps

Once you have customers (OrganizationUsers), you can:
- [Create invoices](invoices.md) for them
- [Create contracts](contracts.md) with them
- [Send proposals](proposals.md) to them
- [Manage their payment methods](#payment-methods) for invoice charging
