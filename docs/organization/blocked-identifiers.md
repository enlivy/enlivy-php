# Blocked Identifiers

Keep an email address, an email domain or a phone number out of your organization. A blocked identifier is refused where a person registers or signs in, and your organization no longer emails it.

Two lists apply at once: the platform-wide list Enlivy maintains, and your organization's own. You can only edit yours. An organization may switch the platform list off for itself, with the setting
`platform_blocked_identifiers_is_enabled`; its own list always applies.

## Listing

```php
use Enlivy\Enums\BlockedIdentifier\Sources;
use Enlivy\Enums\BlockedIdentifier\Types;

// Your organization's own entries
$mine = $client->blockedIdentifiers->list();

// Yours plus the platform defaults
$all = $client->blockedIdentifiers->list([
    'source' => Sources::ALL->value,
    'type'   => [Types::EMAIL->value, Types::EMAIL_DOMAIN->value],
]);

foreach ($all->getData() as $row) {
    echo "{$row->type}  {$row->value}  ({$row->source})\n";
}
```

| Filter | Notes |
|--------|-------|
| `source` | `organization` (default), `platform`, or `all` |
| `type` | Array of `email`, `email_domain`, `phone_number` |
| `q` | Searches `value` and `normalized_value`: see the matching note below |

`Sources::ALL` is a query directive, not a value a row carries: a stored row is always `organization` or `platform`.

## Adding an entry

```php
use Enlivy\Enums\BlockedIdentifier\Types;

$client->blockedIdentifiers->create([
    'type'   => Types::EMAIL_DOMAIN->value,
    'value'  => 'spam.example',
    'reason' => 'Repeated chargebacks',
]);
```

| Field | Notes |
|-------|-------|
| `type` | Required |
| `value` | Required; validated against the shape `type` implies, and unique within your organization |
| `reason` | Optional free text, max 255 |

`normalized_value` is derived server-side and is the key matching actually runs on: a number stored as `+40 746 047 047` is still found by its digits alone. It is read-only, as is `created_by_user_id`.

On update, sending `type` requires sending `value` with it: the shape rule applies to the pair, not to whichever half arrives.

```php
$client->blockedIdentifiers->update('org_blocked_ident_xxx', ['reason' => 'Resolved']);
$client->blockedIdentifiers->delete('org_blocked_ident_xxx');
```

Platform entries are read-only. They appear under `source => 'all'` so you can see what is already covered before adding your own.

## Checking a value

Ask whether something is blocked without submitting a form, useful for validating a field as the user types:

```php
$answer = $client->misc->determineIsEmailBlocked(['value' => 'someone@spam.example']);

if ($answer->is_blocked) {
    echo "Blocked by the {$answer->source} list ({$answer->type})\n";
}
```

```php
$answer = $client->misc->determineIsPhoneNumberBlocked([
    'value'        => '0746047047',
    'country_code' => 'RO',   // needed when the number is not in international form
]);
```

Both answer the same shape:

| Field | Notes |
|-------|-------|
| `is_blocked` | The only field always populated |
| `type` | Which rule matched: an email can be caught as itself or by its domain |
| `source` | `organization` or `platform` |
| `value` | The stored entry that matched, not the value you sent |
| `reason` | Whatever was recorded on that entry |

Everything but `is_blocked` is `null` when nothing matched.

## Where blocking is enforced

An entry takes effect at once:

| Where | What happens |
|-------|--------------|
| Registration in the customer portal, `userClientPortalSessions->create()`, a subscription asked for from a public page, a helpdesk visitor | A blocked email is refused with a 422 |
| The contacts a customer adds or edits in the portal | A blocked email or phone number is refused with a 422 |
| Every email your organization sends | A blocked address is left out of it, `cc` and `bcc` too, **with no error**: the call answers as if it was sent |

Your own calls are not held to it: `organizationUsers->create()` takes a blocked address. Blocking does not remove
records that already exist either. Review your existing users separately.

## Related

- [Organization Users](users.md): the records these rules gate
- [Customer Portal](customer-portal.md): portal session creation
- [Enums](../enums.md): `BlockedIdentifier\Types`, `BlockedIdentifier\Sources`
