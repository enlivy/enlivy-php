# Customer Portal

Allow external customers to access their invoices, contracts, receipts, and reports through authenticated portal sessions.

## Key Concepts

### Portal Session Structure

```
Portal Session
    |
    +-- Organization User (the customer)
    +-- Permissions (what they can access)
    +-- Authentication Method (how they verify identity)
    +-- Expiration (session validity)
```

### Authentication Methods

| Method | Description |
|--------|-------------|
| `email` | The default. Enlivy emails the customer a code, and the token is refused until [the code is confirmed](#session-confirmed-by-a-code) |
| `phone` | The same, with a code your own server delivers: Enlivy sends nothing. Read it in `authentication_verification_code` |
| `magic_authentication` | No code: the token and the link work [at once](#session-without-a-code), so give them to nobody but the customer |

### Permissions

| Permission | Description |
|------------|-------------|
| `invoices` | View invoices and download PDFs |
| `network_exchanges` | View PEPPOL network exchanges |
| `receipts` | View payment receipts |
| `contracts` | View and download contracts |
| `reports` | View and submit reports |
| `payment_methods` | Manage saved payment methods |
| `helpdesk` | Reach the support desk: the one to grant a session minted only for chat |
| `working_time` | Record and review working time |
| `payslips` | View and download payslips |
| `knowledge` | Read guidelines and playbooks |
| `billing_schedules` | View and manage subscriptions |
| `projects` | View the projects they belong to |
| `prospects` | Work the prospect pipelines a project grants them |
| `checkout` | Buy a billing package from the catalog |
| `engagement_emails` | Read the sales emails they received |

A session created with a list reaches only what it lists. One created without `permissions` reaches
everything. Every session keeps its profile, proposals, the package catalog and the choice of
session, which a narrow session needs to identify the customer and finish what it was opened for.
The portal overview follows the same rule: a section the session cannot reach answers empty.

Inside `reports`, `knowledge`, `projects` and `prospects`, which report schemas, playbooks,
guidelines and pipelines a person reaches is set with access grants. See
[Portal Access](portal-access.md).

### Portal Base URL

Where customers actually land. Read it off the organization rather than hardcoding a host: an
organization that has verified a custom domain is served from that domain, and the fallback host is
server configuration you cannot derive:

```php
$organization = $client->organizations->retrieve('org_xxx');

echo $organization->customer_portal_base_url; // https://portal.example.com
```

## Calling the API as the Customer

`EnlivyPortalClient` answers what the customer of a session sees. It needs the session's `token` and the id of
the organization the session belongs to: a portal token alone does not say which.

```php
<?php

use Enlivy\EnlivyPortalClient;

$portal = new EnlivyPortalClient([
    'portal_token' => 'session-uuid-token', // $session->token, of a session whose status is `success`
    'organization_id' => 'org_xxx',
]);

// Issued and not yet paid
$unpaid = $portal->invoices->list([
    'status_group' => 'unpaid',
]);

foreach ($unpaid as $invoice) {
    echo "{$invoice->formatted_number}: {$invoice->total} {$invoice->currency}, due {$invoice->due_at}\n";
}

$pdf = $portal->invoices->download('org_inv_xxx');
```

### Filters of the Portal's Invoices

| Filter | Takes |
|--------|-------|
| `status_group` | `issued`, `unpaid` or `settled`, one or several: see [Statuses](invoices.md#statuses) |
| `status` | One [status](invoices.md#statuses) |
| `type` | `standard`, `reversal`, `proforma`, `advance`, one or several |
| `direction` | `outbound` the customer owes, `inbound` they issued to the organization |
| `issued_at_from`, `issued_at_to`, `due_at_from`, `due_at_to`, `paid_at_from`, `paid_at_to` | A moment |
| `issued_within_last_days`, `paid_within_last_days` | A number of days |
| `currency`, `total`, `total_from`, `total_to` | |
| `q` | Text of 3 characters or more. Beside it `currency`, `total`, `total_from` and `total_to` are not applied |
| `limit`, `page`, `order` | See [Filters](../filters.md) |

```php
<?php

$paid = $portal->invoices->list([
    'status_group' => 'settled',
    'issued_at_from' => '2026-01-01T00:00:00Z',
    'issued_at_to' => '2026-12-31T23:59:59Z',
    'order' => 'desc',
]);
```

## Creating a Portal Session

### Session without a Code

Your application has already signed the customer in, so there is nothing more to prove:

```php
<?php

use Enlivy\EnlivyClient;
use Enlivy\EnlivyPortalClient;

$client = new EnlivyClient([
    'api_key' => '1|your_token',
    'organization_id' => 'org_xxx',
]);

$session = $client->userClientPortalSessions->create([
    'name' => 'Invoice Access Session',

    // The customer, by id or by email
    'organization_user_id' => 'org_user_xxx',
    // 'email' => 'customer@example.com',

    'authentication_method' => 'magic_authentication',
]);

echo $session->status;                   // success
echo $session->magic_authentication_url; // sign the customer in to the portal with this link

// Or call the API as the customer, at once
$portal = new EnlivyPortalClient([
    'portal_token' => $session->token,
    'organization_id' => 'org_xxx',
]);
$unpaid = $portal->invoices->list(['status_group' => 'unpaid']);
```

### Session Confirmed by a Code

With `email`, the default, the customer proves that the address is theirs. Until then the session is `pending` and its
token is refused with a `401`:

```php
<?php

use Enlivy\EnlivyPortalClient;

// 1. Enlivy emails a code to the customer
$session = $client->userClientPortalSessions->create([
    'name' => 'Invoice Access Session',
    'organization_user_id' => 'org_user_xxx',
    'authentication_method' => 'email',
]);

echo $session->status; // pending

// 2. The customer types the code in your page. It goes in `token`; a wrong one is a 422
$code = '123456';
$session = $client->userClientPortalSessions->confirmVerificationCode($session->id, ['token' => $code]);

// 3. From now on the token is accepted
if ($session->status === 'success') {
    $portal = new EnlivyPortalClient([
        'portal_token' => $session->token,
        'organization_id' => 'org_xxx',
    ]);
    $unpaid = $portal->invoices->list(['status_group' => 'unpaid']);
}
```

`resendVerificationCode($session->id)` sends a new code while the session is `pending` and not expired, and
`expire($session->id)` ends a session.

A session opened by an `email` that several contacts share is `awaiting_user_selection` after the code. The customer
says who they are, and then it is `success`:

```php
<?php

use Enlivy\EnlivyPortalClient;

$portal = new EnlivyPortalClient(['portal_token' => 'session-uuid-token', 'organization_id' => 'org_xxx']);

foreach ($portal->session->candidateUsers() as $candidate) {
    echo "{$candidate->id}: {$candidate->name}\n";
}

$session = $portal->session->bindUser(['organization_user_id' => 'org_user_xxx']);
```

### Session with Permissions

```php
<?php

$session = $client->userClientPortalSessions->create([
    'name' => 'Invoice & Receipts Access',
    'organization_user_id' => 'org_user_xxx',

    // Specific permissions
    'permissions' => [
        'invoices',
        'receipts',
    ],

    // How long it lasts: a number of hours, or a moment
    'validity_hours' => 24,
    // 'expires_at' => gmdate('Y-m-d\TH:i:s\Z', strtotime('+2 days')),

    'authentication_method' => 'email', // then confirm the code, as above
]);

echo "Status: {$session->status}\n"; // pending
echo "Expires at: {$session->expires_at}\n";
```

### Session with Full Access

```php
<?php

$session = $client->userClientPortalSessions->create([
    'name' => 'Full Portal Access',
    'organization_user_id' => 'org_user_xxx',

    // No `permissions`: the session reaches everything

    'validity_hours' => 48,
    'authentication_method' => 'magic_authentication', // No verification needed
]);

// The link that signs the customer in: on a session of this method alone, until it expires
echo $session->magic_authentication_url;
```

### Session by Email

```php
<?php

// Find customer by email instead of ID
$session = $client->userClientPortalSessions->create([
    'name' => 'Customer Portal Session',
    'email' => 'customer@example.com', // Must exist as organization user

    'permissions' => ['invoices', 'contracts'],
    'validity_hours' => 2,
    'authentication_method' => 'email', // then confirm the code, as above
]);
```

## Listing Portal Sessions

```php
<?php

$sessions = $client->userClientPortalSessions->list([
    'include' => ['organization_user'],
]);

foreach ($sessions as $session) {
    $status = $session->status;
    $expired = strtotime((string) $session->expires_at) < time() ? ' (expired)' : '';

    echo "Session: {$session->name}{$expired}\n";
    echo "  ID: {$session->id}\n";
    echo "  Status: {$status}\n";
    echo "  Authentication: {$session->authentication_method}\n";
    echo "  Permissions: " . implode(', ', $session->permissions ?? []) . "\n";
    echo "  Last used: {$session->last_used_at}\n";
    echo "  Expires: {$session->expires_at}\n";
}
```

### Filter by User

```php
<?php

$sessions = $client->userClientPortalSessions->list([
    'organization_user_id' => 'org_user_xxx',
    'include' => ['organization_user'],
]);
```

## Retrieving a Session

```php
<?php

$session = $client->userClientPortalSessions->retrieve('oucp_sess_xxx', [
    'include' => ['organization_user', 'organization'],
]);

echo "Session: {$session->name}\n";
echo "Token: {$session->token}\n";
echo "Status: {$session->status}\n";
echo "Authentication Method: {$session->authentication_method}\n";
echo "Permissions: " . implode(', ', $session->permissions ?? []) . "\n";
echo "Customer: {$session->organization_user?->data->email}\n";
echo "Expires: {$session->expires_at}\n";
echo "Last used: {$session->last_used_at}\n";
```

## Field Reference

### Required Fields

| Field | Type | Description |
|-------|------|-------------|
| `name` | string | Session name/description |

### Optional Fields

| Field | Type | Description |
|-------|------|-------------|
| `organization_user_id` | string | Customer's organization user ID |
| `email` | string | Customer's email (alternative to user ID) |
| `permissions` | array | See [Permissions](#permissions). Left out, the session reaches everything |
| `validity_hours` | integer | Hours until expiration: 8 when left out, 8760 (365 days) at most. Prefer a short window; see [Embedded Support](../embedded-support.md) for the chat-widget recommendation. |
| `expires_at` | datetime | Specific expiration datetime (max 365 days from now) |
| `authentication_method` | string | `email` (default), `phone` or `magic_authentication`: see [Authentication Methods](#authentication-methods) |

Note: Either `organization_user_id` or `email` must be provided to identify the customer.

### Response Fields

| Field | Type | Description |
|-------|------|-------------|
| `id` | string | Session ID |
| `organization_id` | string | Organization ID |
| `organization_user_id` | string | Customer user ID |
| `name` | string | Session name |
| `token` | string | What `EnlivyPortalClient` takes as `portal_token`, accepted while `status` is `success` |
| `magic_authentication_url` | string | The link that signs the customer in, with `magic_authentication` alone |
| `status` | string | `pending`, `email_verification_sent`, `awaiting_user_selection`, `success` or `expired` |
| `authentication_method` | string | How user authenticates |
| `authentication_verification_code` | string | The code to confirm. With `phone`, deliver it yourself |
| `permissions` | array | Granted permissions |
| `last_used_at` | datetime | Last access timestamp |
| `expires_at` | datetime | Expiration timestamp |
| `created_at` | datetime | Creation timestamp |
| `updated_at` | datetime | Last update timestamp |

### Include Options

| Include | Description |
|---------|-------------|
| `organization` | Organization details |
| `organization_user` | Customer user details |

## Complete Example: Link to the Customer's Invoices

```php
<?php

use Enlivy\Enlivy;
use Enlivy\EnlivyClient;
use Enlivy\Exception\ValidationException;

Enlivy::setApiKey('1|your_token');
Enlivy::setOrganizationId('org_xxx');

$client = new EnlivyClient();

try {
    // 1. Get the customer
    $customer = $client->organizationUsers->retrieve('org_user_xxx');

    // 2. Create a portal session for invoice access
    $session = $client->userClientPortalSessions->create([
        'name' => "Invoice access for {$customer->first_name}",
        'organization_user_id' => $customer->id,

        // Only invoice access
        'permissions' => ['invoices'],

        // 2 hour validity
        'validity_hours' => 2,

        // Skip verification for one-click access
        'authentication_method' => 'magic_authentication',
    ]);

    // 3. The link to give the customer
    $portalUrl = $session->magic_authentication_url;

    echo "Give this URL to your customer alone: {$portalUrl}\n";
    echo "Valid until: {$session->expires_at}\n";

    // 4. Enlivy sends nothing for this method: email the link yourself
    // sendEmail($customer->email, 'View Your Invoices', $portalUrl);

} catch (ValidationException $e) {
    echo "Validation error: {$e->getMessage()}\n";
    print_r($e->errors());
}
```

## Complete Example: Report Submission Portal

```php
<?php

use Enlivy\Enlivy;
use Enlivy\EnlivyClient;
use Enlivy\EnlivyPortalClient;
use Enlivy\Exception\ValidationException;

Enlivy::setApiKey('1|your_token');
Enlivy::setOrganizationId('org_xxx');

$client = new EnlivyClient();

try {
    // 1. Open the session. Enlivy emails the team member a code
    $session = $client->userClientPortalSessions->create([
        'name' => 'Weekly Report Submission',
        'email' => 'team-member@example.com', // a contact of the organization

        // Reports permission only
        'permissions' => ['reports'],

        // 1 week validity
        'validity_hours' => 168,

        // Require email verification
        'authentication_method' => 'email',
    ]);

    // 2. Confirm the code they typed in your page
    $code = '123456';
    $session = $client->userClientPortalSessions->confirmVerificationCode($session->id, ['token' => $code]);

    // 3. Act as them, until the session expires
    $portal = new EnlivyPortalClient([
        'portal_token' => $session->token,
        'organization_id' => 'org_xxx',
    ]);

    $report = $portal->reports->create([
        'organization_report_schema_id' => 'org_rep_sch_xxx',
        'report_date' => '2026-02-06',
        'report_map' => ['org_rep_sch_f_xxx' => 'All deliveries are on time.'], // the answers, by field id
        'status' => 'submitted',
    ]);

    echo "Report {$report->id} submitted\n";

} catch (ValidationException $e) {
    echo "Validation error: {$e->getMessage()}\n";
    print_r($e->errors());
}
```

## Worker-Facing Endpoints

A portal session belonging to an employed person reaches their own payroll records:

```php
<?php

// The worker's own month, and their confirmation of it
$month = $portal->workingTimeDays->month([
    'organization_employment_id' => 'employment_xxx',
    'month' => '2026-09',
]);

$portal->workingTimeDays->attestMonth([
    'organization_employment_id' => 'employment_xxx',
    'month' => '2026-09',
]);

// Their payslips
$payslips = $portal->payslips->list();
$pdf = $portal->payslips->download('payslip_xxx');
```

`attestMonth` takes no `attestation_method` on this lane: the portal caller is the worker, so it
always records `worker_confirmed`. The back-office endpoint is the second-party half of the same
confirmation and rejects that method. See [Payroll](payroll.md).

## Engagement Emails

A customer reads the sales emails sent to them and chooses which lists still reach them:

```php
<?php

$emails = $portal->engagement->receivedEmails();
$preferences = $portal->engagement->preferences();

$portal->engagement->updatePreferences([
    'organization_engagement_list_id' => 'org_englist_xxx', // null for every list
    'opted_out' => true,
]);
```

## What the Portal Returns

The portal answers each document as the customer reads it, not as the organization does:

- A document's `sender_user` and `receiver_user` carry only `id`, `name`, `first_name`, `last_name` and
  `avatar_url`.
- An include a portal route does not list is refused with a `422`. The SDK checks the portal
  `invoices`, `receipts`, `contracts` and `proposals` includes before sending; see
  [Includes](../includes.md#customer-portal).
- A proposal leaves out the organization-only fields; see
  [Proposals](proposals.md#the-portal-shape).

## Security Best Practices

1. **Use minimal permissions**: Only grant access to what's needed
2. **Short expiration**: Use short session durations for sensitive data
3. **Require verification**: Use `email`, unless your own application has already signed the person in
4. **Track usage**: Monitor `last_used_at` for suspicious activity
5. **Audit sessions**: Regularly review active sessions
6. **Named sessions**: Use descriptive names to track session purposes

## Related

- [Organization Users](users.md) - Customer accounts
- [Invoices](invoices.md) - Customer invoices
- [Contracts](contracts.md) - Customer contracts
- [Reports](reports.md) - Customer reports
- [Receipts](receipts.md) - Payment receipts
- [Payroll](payroll.md) - Employments, working time, and payslips
