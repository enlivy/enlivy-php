# Sandboxes

A sandbox is a second organization that mirrors a live one's configuration but moves no money. Bill against it, sign contracts in it, email your own people from it. What
it does not do is [listed below](#what-a-sandbox-does-not-do).

Every organization reports which side of that line it sits on:

```php
use Enlivy\Enums\Organization\Environments;

$organization = $client->organizations->retrieve('org_xxx');

if ($organization->environment === Environments::SANDBOX->value) {
    // safe to experiment
}
```

| Value | Meaning |
|-------|---------|
| `live` | Real organization. Outbound calls go out. |
| `sandbox` | Mirror of a live organization. No money moves and no webhook leaves, but [some emails and texts are really sent](#what-a-sandbox-does-not-do). |

## Creating a Sandbox

```php
$sandbox = $client->organizations->createSandbox('org_xxx', [
    'name' => 'Acme Staging',
]);

echo $sandbox->id;                  // its own organization id
echo $sandbox->organization_id;     // the live organization it mirrors
echo $sandbox->environment;         // 'sandbox'
```

The sandbox is a full organization with its own id, so point a client at it the same way you would any other:

```php
use Enlivy\EnlivyClient;

$client = new EnlivyClient([
    'api_key' => '1|your_token',
    'organization_id' => 'org_sandbox_xxx', // the sandbox's own id
]);

$client->invoices->list();
```

Two rules are enforced server-side, both answered as a 422:

- A sandbox cannot itself be copied: mirrors do not nest.
- An organization may hold only a small number of sandboxes at a time.

## What Carries Over

Enough for the sandbox to behave like the organization it mirrors, and nothing that would let it act on that organization's behalf.

**Copied:** legal identity and address, company information, locale and currency settings, branding colors, accounting contact details, and the whole tax configuration: registrations, filing jurisdictions and types, tax classes with their rates, and the tax-behavior settings.

Tax configuration is copied because it is what decides whether a sale is taxed at all, and at what rate. A sandbox that started empty would charge differently from the organization it mirrors, which would defeat the point of rehearsing there.

**Not copied:** records, such as invoices, receipts, contracts, prospects, users, products. Also not copied: filing periods and tax events, which are the ledger the configuration produces rather than part of it; the sandbox builds its own from its own documents.

**Used from the live organization, until the sandbox connects its own:** the email account, Slack and the AI provider.

**Always used from the live organization:** its SMS connection. Without one there, a text is refused as it is live.

**Not inherited:** Stripe, ANAF and the portal domain. Connect a test-mode Stripe account to the sandbox and card
features come back.

## What a Sandbox Does Not Do

Some calls are refused, and some answer as if they had worked. The second kind is what your tests must not trust:

| What you do | What happens |
|-------------|--------------|
| `invoices->charge()`, `invoices->refund()` | Refused: `402`, `non_production_organization` |
| `eventDestinations->test()` | Refused: `422` |
| A record changes | **Nothing is delivered, and nothing says so**: no webhook, no Slack message, no App |
| Email to an address outside the allowlist | **Dropped, and nothing says so**: the call answers ok, and an invoice still becomes `sent_email` |
| Email to an address on the allowlist | It is really sent. The allowlist is the live organization's owner and contacts, **its customers included** |
| A text to a number outside the allowlist | **Not sent, and nothing says so**: the call answers ok, and the text is kept as a [delivery](organization/message-deliveries.md) with the status `suppressed` |
| A text to a number on the allowlist | It is really sent, on the live organization's SMS account. The allowlist is the numbers of the live organization's contacts, **its customers included**, and its owner's verified number |
| E-invoices to ANAF | They go to ANAF's test environment |

So test your webhook receiver with a live organization's `eventDestinations->test()`, and give a sandbox's customers
addresses and phone numbers of your own.

What stays inside Enlivy works as it does live: issuing documents, computing tax, running billing schedules.

## Related

- [Authentication](authentication.md): pointing a client at an organization
- [Taxes](organization/taxes.md): the configuration a sandbox inherits
- [Integrations](integrations.md): connecting a sandbox's own credentials
- [Enums](enums.md): `Organization\Environments`
