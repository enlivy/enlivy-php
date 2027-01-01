# OAuth Server

Build third-party applications that integrate with Enlivy using OAuth 2.0. Enlivy acts as an OAuth Provider allowing external apps (Zapier, Make, n8n) to connect to your data.

## Key Concepts

### Token Types

| Token Type | Prefix | TTL | Purpose |
|------------|--------|-----|---------|
| Client ID | `oac_` | N/A | Identifies your application |
| Authorization Code | `oauc_` | 10 min | Temporary code exchanged for tokens |
| Access Token | `eat_` | 1 hour | API authentication |
| Refresh Token | `ert_` | 90 days unused | Obtain new access tokens; each refresh issues a new one |

### Authorization Flow

```
Third-Party App         Enlivy API            User Browser
      |                      |                      |
      | 1. Redirect to /oauth/authorize             |
      |--------------------------------------------->|
      |                      |                      |
      |                      |  2. User logs in     |
      |                      |  3. Consent screen   |
      |                      |  4. User approves    |
      |                      |                      |
      |<------------------------------------|       |
      | 5. Redirect with code               |       |
      |                                             |
      | 6. POST /oauth/token                        |
      |-------------------->|                       |
      |                     |                       |
      |<--------------------|                       |
      | 7. Access + Refresh tokens                  |
```

### What an Access Token Reaches

An access token acts only inside the organizations the user granted, within its scopes. Outside
them it reaches its own grant (`oauth/me`) and the organization list, and nothing else: it cannot
mint personal access tokens, register OAuth clients or read an organization it was not granted.

A `:read` scope changes nothing. A call that changes something needs the `:write` scope of its area,
and `required_scopes` names it when it is missing.

Responses are shaped by the token's scopes too: a section of a response that needs an ability the
token was not granted is left out, even when the user who approved it could see it.

A refused organization call answers `403` with the refusal code `route_denied` and the facts
`denied_by`, `required_abilities` and `required_scopes`. `denied_by` is `membership` (the user is not
in the organization), `organization` (the token was not granted it), `scope` (the token lacks a
scope), `role` (the user's role lacks the ability) or `first_party` (the route answers Enlivy's own
clients only). `required_scopes` lists the scopes that would open the call when the reason is
`scope`. See [Errors](errors.md).

```php
<?php

use Enlivy\Exception\ForbiddenException;

try {
    $client->invoices->list();
} catch (ForbiddenException $e) {
    if ($e->getRefusalCode() === 'route_denied' && $e->getFacts()['denied_by'] === 'scope') {
        // Ask the user to authorize again with $e->getFacts()['required_scopes']
    }
}
```

## Registering Your Application

OAuth clients are registered and managed in the Enlivy app, where you receive the client ID
(`oac_xxx`) and the client secret. The API endpoints behind that screen accept only a dashboard
sign-in, so an API key or OAuth token cannot create or edit clients.

## Authorization Flow

### 1. Redirect User to Authorize

```php
<?php

$clientId = 'oac_xxx';
$redirectUri = 'https://myapp.com/callback';
$scopes = 'accounting:read prospects:read';
$state = bin2hex(random_bytes(16)); // CSRF protection

$authUrl = "https://api.enlivy.com/oauth/authorize?" . http_build_query([
    'client_id' => $clientId,
    'redirect_uri' => $redirectUri,
    'response_type' => 'code',
    'scope' => $scopes,
    'state' => $state,
]);

// Store state in session for verification
$_SESSION['oauth_state'] = $state;

// Redirect user
header("Location: {$authUrl}");
exit;
```

### 2. Handle Callback

```php
<?php
// callback.php

// Verify state
if ($_GET['state'] !== $_SESSION['oauth_state']) {
    die('Invalid state - possible CSRF attack');
}

$code = $_GET['code'];

// Exchange code for tokens
$ch = curl_init('https://api.enlivy.com/oauth/token');
curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => http_build_query([
        'grant_type' => 'authorization_code',
        'client_id' => 'oac_xxx',
        'client_secret' => 'your_client_secret',
        'code' => $code,
        'redirect_uri' => 'https://myapp.com/callback',
    ]),
    CURLOPT_RETURNTRANSFER => true,
]);
$response = json_decode(curl_exec($ch));
curl_close($ch);

// Keep them with the user, encrypted
$tokens = [
    'access_token' => $response->access_token,   // eat_xxx
    'refresh_token' => $response->refresh_token, // ert_xxx
    'expires_in' => $response->expires_in,       // 3600 seconds
];
```

### 3. Use Access Token

```php
<?php

use Enlivy\EnlivyClient;

$client = new EnlivyClient([
    'access_token' => 'eat_xxx',
    'organization_id' => 'org_xxx',
]);

$invoices = $client->invoices->list();
```

## Token Management

### Refresh Token

```php
<?php

$ch = curl_init('https://api.enlivy.com/oauth/token');
curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => http_build_query([
        'grant_type' => 'refresh_token',
        'client_id' => 'oac_xxx',
        'client_secret' => 'your_client_secret',
        'refresh_token' => 'ert_xxx',
    ]),
    CURLOPT_RETURNTRANSFER => true,
]);
$response = json_decode(curl_exec($ch));
curl_close($ch);

// Both are new: keep them in place of the old ones
$tokens = [
    'access_token' => $response->access_token,
    'refresh_token' => $response->refresh_token,
];
```

### Auto-Refresh with SDK

```php
<?php

use Enlivy\EnlivyClient;

$tokens = ['access_token' => 'eat_xxx', 'refresh_token' => 'ert_xxx']; // as you stored them

$client = new EnlivyClient([
    'access_token' => $tokens['access_token'],
    'refresh_token' => $tokens['refresh_token'],
    'client_id' => 'oac_xxx',
    'client_secret' => 'your_client_secret',
    'organization_id' => 'org_xxx',
    'on_token_refresh' => function (string $accessToken, string $refreshToken) use (&$tokens): void {
        // Store both here, in place of the old ones
        $tokens = ['access_token' => $accessToken, 'refresh_token' => $refreshToken];
    },
]);

// Client will auto-refresh on 401
$invoices = $client->invoices->list();
```

Set `client_id` and `client_secret` once with `Enlivy::configure()` when many clients share them:
[Global and Per-Client Credentials](authentication.md#global-and-per-client-credentials). A token that can
no longer be renewed is a `401` `AuthenticationException`, whose `getRefusalCode()` is `invalid_token`.

A refresh token lapses after 90 days without use. Refreshing rotates it: always store the new
refresh token. Presenting a refresh token that was already rotated, more than a minute after its
rotation, revokes every token issued from it, so the user has to authorize your app again.

### Revoke Token

```php
<?php

$ch = curl_init('https://api.enlivy.com/oauth/token/revoke');
curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => http_build_query([
        'token' => 'eat_xxx',
        'client_id' => 'oac_xxx',
        'client_secret' => 'your_client_secret',
    ]),
    CURLOPT_RETURNTRANSFER => true,
]);
curl_exec($ch);
curl_close($ch);
```

### Inspect the Current Token

```php
<?php

$me = $client->oauthTokens->me();

echo $me->client_id;       // the app the token was issued to; null for an API key
print_r($me->scopes);       // null for an API key made before keys had scopes
print_r($me->organizations);
echo $me->expires_at;      // epoch seconds
```

## Device Sign-In

A public client with no browser of its own (a CLI, an assistant) signs in with the device flow
(RFC 8628): it asks for a code, shows the person where to approve it, and polls the token endpoint
until they do. Public clients hold no secret and need S256 PKCE for the browser flow; the device flow
needs neither.

```php
<?php

$started = $client->oauthTokens->deviceCode([
    'client_id' => 'oac_xxx',
    'scope' => 'apps:develop',
]);

echo "Open {$started->verification_uri} and enter {$started->user_code}\n";
// or send the person straight to $started->verification_uri_complete

do {
    sleep($started->interval);

    try {
        $token = $client->oauthTokens->create([
            'grant_type' => 'urn:ietf:params:oauth:grant-type:device_code',
            'device_code' => $started->device_code,
            'client_id' => 'oac_xxx',
        ]);
        break;
    } catch (\Enlivy\Exception\ApiException $e) {
        $error = $e->getBody()['error'] ?? null;

        if ($error === 'slow_down') {
            $started->interval += 5;
        } elseif ($error !== 'authorization_pending') {
            throw $e; // access_denied, expired_token
        }
    }
} while (true);

echo $token->access_token;
```

The code lives `expires_in` seconds. `scope` defaults to everything the client may ask for; the
`apps:develop` and `apps:draft` scopes are asked for by name and only by Enlivy's own clients.

## Available Scopes

| Scope | Name | Description |
|-------|------|-------------|
| `accounting:read` | Read Accounting Data | View invoices, receipts, bank accounts, transactions, products, billing |
| `accounting:write` | Write Accounting Data | Create, update, delete accounting data |
| `prospects:read` | Read Prospects | View prospects, activities, and related data |
| `prospects:write` | Write Prospects | Create, update, delete prospects and activities |
| `contracts:read` | Read Contracts | View contracts, signatures, statuses |
| `contracts:write` | Write Contracts | Create, update, delete contracts |
| `webhooks:manage` | Manage Event Destinations | Manage event destinations and subscribe to real-time event delivery |
| `sales:read` | Read Sales | View billing packages and proposals |
| `sales:write` | Write Sales | Create, update, and delete billing packages and proposals |
| `workspace:read` | Read Workspace | View projects, tasks, playbooks, guidelines, reports, and files |
| `workspace:write` | Write Workspace | Create, update, and delete projects, tasks, playbooks, guidelines, reports, and files |
| `payroll:read` | Read Payroll | View payslips, employments and working time records |
| `payroll:write` | Write Payroll | Create, update, and delete payslips, employments and working time records |
| `helpdesk:read` | Read Helpdesk | View support conversations, inboxes, teammates, visitors, and inbound email |
| `helpdesk:write` | Write Helpdesk | Reply to, assign, and manage support conversations, inboxes, teammates, and rules |
| `team:read` | Read Team | View users, roles, portal sessions, and notifications |
| `team:write` | Write Team | Create, update, and delete users, roles, portal sessions, and notifications |
| `organization:manage` | Manage Organization | Manage organization settings, billing, and blocked identifiers |
| `*` | Full Access | All scopes (wildcard) |

## Managing Consent

Users review, narrow and revoke the apps they connected in the Enlivy app. A scope or organization
removed there stops working at your app's next token refresh.

## Complete Example: OAuth Integration

```php
<?php

use Enlivy\EnlivyClient;

// Register the app in the Enlivy app first to get its client ID and secret.

// In your app's OAuth callback handler:
class OAuthCallbackHandler
{
    private string $clientId = 'oac_xxx';
    private string $clientSecret = 'your_stored_secret';
    private string $redirectUri = 'https://invoicesyncpro.com/oauth/callback';

    public function handleCallback(string $code, string $state): void
    {
        // Verify state matches session
        if ($state !== $_SESSION['oauth_state']) {
            throw new \Exception('Invalid state');
        }

        // Exchange code for tokens
        $tokens = $this->exchangeCodeForTokens($code);

        // Store tokens for this user
        $this->saveUserTokens(
            $tokens['access_token'],
            $tokens['refresh_token']
        );

        // Now you can make API calls
        $client = new EnlivyClient([
            'access_token' => $tokens['access_token'],
            'refresh_token' => $tokens['refresh_token'],
            'client_id' => $this->clientId,
            'client_secret' => $this->clientSecret,
            'organization_id' => 'org_xxx',
            'on_token_refresh' => fn ($at, $rt) => $this->saveUserTokens($at, $rt),
        ]);

        $invoices = $client->invoices->list();
        echo "Found " . count($invoices) . " invoices\n";
    }

    private function exchangeCodeForTokens(string $code): array
    {
        $ch = curl_init('https://api.enlivy.com/oauth/token');
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query([
                'grant_type' => 'authorization_code',
                'client_id' => $this->clientId,
                'client_secret' => $this->clientSecret,
                'code' => $code,
                'redirect_uri' => $this->redirectUri,
            ]),
            CURLOPT_RETURNTRANSFER => true,
        ]);
        $response = json_decode(curl_exec($ch), true);
        curl_close($ch);

        return $response;
    }

    private function saveUserTokens(string $accessToken, string $refreshToken): void
    {
        // Save to your database
    }
}

(new OAuthCallbackHandler())->handleCallback($_GET['code'], $_GET['state']);
```

## Security Best Practices

1. **Store secrets securely**: Never expose client secrets in client-side code
2. **Use HTTPS**: All redirect URIs must use HTTPS
3. **Validate state**: Always verify the state parameter to prevent CSRF
4. **Minimal scopes**: Request only the scopes you need
5. **Rotate tokens**: Use refresh tokens to obtain new access tokens
6. **Secure storage**: Encrypt tokens at rest in your database

## Related

- [Authentication](authentication.md) - API key vs OAuth
- [Event Destinations](organization/event-destinations.md) - Get notified of events (webhooks, Slack)
- [Integrations](integrations.md) - Third-party service integrations
