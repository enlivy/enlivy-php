# Authentication

The Enlivy SDK supports two authentication methods: API Keys and OAuth 2.0.

## API Key Authentication

API keys are the simplest way to authenticate. Create one in the Enlivy app.

### Global Configuration (Recommended)

```php
<?php

use Enlivy\Enlivy;
use Enlivy\EnlivyClient;

// Set globally: all clients will use these settings
Enlivy::setApiKey('1|your_api_token');
Enlivy::setOrganizationId('org_xxx');

// The client takes the global settings
$client = new EnlivyClient();

// Make requests
$invoices = $client->invoices->list();
```

### Per-Client Configuration

```php
<?php

use Enlivy\EnlivyClient;

// Configure per-client
$client = new EnlivyClient([
    'api_key' => '1|your_api_token',
    'organization_id' => 'org_xxx',
]);
```

### Multiple Organizations

```php
<?php

use Enlivy\Enlivy;
use Enlivy\EnlivyClient;

// Set API key globally
Enlivy::setApiKey('1|your_api_token');

// Create clients for different organizations
$clientOrg1 = new EnlivyClient(['organization_id' => 'org_xxx']);
$clientOrg2 = new EnlivyClient(['organization_id' => 'org_yyy']);

// Or specify per-request
$client = new EnlivyClient();
$invoices = $client->invoices->list(['organization_id' => 'org_xxx']);
```

## OAuth 2.0 Authentication

For applications that need to act on behalf of users.

### With Access Token

```php
<?php

use Enlivy\EnlivyClient;

$client = new EnlivyClient([
    'access_token' => 'eat_xxx',
    'organization_id' => 'org_xxx',
]);
```

### With Auto-Refresh

```php
<?php

use Enlivy\EnlivyClient;

$client = new EnlivyClient([
    'access_token' => 'eat_xxx',
    'refresh_token' => 'ert_xxx',
    'client_id' => 'oac_xxx',
    'client_secret' => 'your_client_secret',
    'organization_id' => 'org_xxx',
    'on_token_refresh' => function (string $newAccessToken, string $newRefreshToken) {
        // Store both in your database, in place of the old ones
    },
]);
```

### Global OAuth Configuration

```php
<?php

use Enlivy\Enlivy;
use Enlivy\EnlivyClient;

Enlivy::configure([
    'access_token' => 'eat_xxx',
    'refresh_token' => 'ert_xxx',
    'client_id' => 'oac_xxx',
    'client_secret' => 'your_client_secret',
    'organization_id' => 'org_xxx',
    'on_token_refresh' => function (string $newAccessToken, string $newRefreshToken) {
        // Store both in your database, in place of the old ones
    },
]);

$client = new EnlivyClient();
```

### Global and Per-Client Credentials

Credentials given to a client are not mixed with the global ones. They fall back to the globals in two
groups:

- A person's credentials are `api_key`, `access_token` and `refresh_token`: when a client's config names
  any of them, all three come from the config. Naming one as `null` counts, so a missing token never turns
  into a call as the global person.
- The application's credentials are `client_id` and `client_secret`: when the config names either, both
  come from the config.

A group the config does not name comes from the globals. `on_token_refresh` is the client's own when
given, otherwise the global one: the global callback also hears of the new tokens of a client that brought its
own, so give such a client its own callback. A callback must not throw: the old tokens are already replaced, and
the new ones would then be only in the client. So you can set your OAuth client once and pass each user's tokens:

```php
<?php

use Enlivy\Enlivy;
use Enlivy\EnlivyClient;

Enlivy::configure([
    'client_id' => 'oac_xxx',
    'client_secret' => 'your_client_secret',
]);

$client = new EnlivyClient([
    'access_token' => 'eat_xxx',
    'refresh_token' => 'ert_xxx',
    'organization_id' => 'org_xxx',
]);
```

A client given an `access_token` without a `refresh_token` raises `AuthenticationException` when the
token expires.

## Configuration Options

### All Available Options

```php
<?php

use Enlivy\Enlivy;

Enlivy::configure([
    // Authentication
    'api_key' => '1|token',              // API key authentication
    'access_token' => 'eat_xxx',          // OAuth access token
    'refresh_token' => 'ert_xxx',         // OAuth refresh token
    'client_id' => 'oac_xxx',             // OAuth client ID
    'client_secret' => 'secret',          // OAuth client secret

    // Organization
    'organization_id' => 'org_xxx',       // Default organization

    // Network
    'api_base' => 'https://api.enlivy.com', // API base URL
    'timeout' => 30,                       // Request timeout (seconds)
    'max_network_retries' => 2,            // Retry count
    'max_retry_after' => 30,               // Longest Retry-After waited for (seconds)
    'api_version' => '2026-12-30',         // Version of the API, this release's own when left out

    // SSL
    'verify_ssl_certs' => true,           // Verify SSL certificates
    'ca_bundle_path' => null,             // Custom CA bundle path

    // Callbacks
    'on_token_refresh' => null,           // Token refresh callback
]);
```

### Custom API Base (Self-Hosted)

```php
<?php

use Enlivy\Enlivy;
use Enlivy\EnlivyClient;

// For self-hosted or development
Enlivy::setApiBase('https://api.your-domain.com');
Enlivy::setApiKey('1|token');

$client = new EnlivyClient();
```

## Environment-Based Configuration

```php
<?php

use Enlivy\Enlivy;
use Enlivy\EnlivyClient;

// Load from environment variables
Enlivy::configure([
    'api_key' => getenv('ENLIVY_API_KEY'),
    'organization_id' => getenv('ENLIVY_ORGANIZATION_ID'),
    'api_base' => getenv('ENLIVY_API_BASE') ?: 'https://api.enlivy.com',
]);

$client = new EnlivyClient();
```

## Laravel Integration

```php
<?php
// config/enlivy.php

return [
    'api_key' => env('ENLIVY_API_KEY'),
    'organization_id' => env('ENLIVY_ORGANIZATION_ID'),
    'api_base' => env('ENLIVY_API_BASE', 'https://api.enlivy.com'),
];
```

`Enlivy::configure()` takes the SDK's settings alone and refuses any other key. Keep your own, such as a webhook's
signing secret, in another file: `services.enlivy.webhook_secret` in `config/services.php`.

```php
<?php
// app/Providers/EnlivyServiceProvider.php

namespace App\Providers;

use Enlivy\Enlivy;
use Enlivy\EnlivyClient;
use Illuminate\Support\ServiceProvider;

class EnlivyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(EnlivyClient::class, function () {
            Enlivy::configure(config('enlivy'));
            return new EnlivyClient();
        });
    }
}
```

```php
<?php
// Usage in controller

use Enlivy\EnlivyClient;

class InvoiceController extends Controller
{
    public function __construct(
        private EnlivyClient $enlivy
    ) {}

    public function index()
    {
        $invoices = $this->enlivy->invoices->list();
        return view('invoices.index', compact('invoices'));
    }
}
```

## Testing

### Reset Configuration

```php
<?php

use Enlivy\Enlivy;

// In your test setUp
Enlivy::reset();

// Configure for tests
Enlivy::setApiKey('test_key');
Enlivy::setApiBase('http://localhost:8080');
```

### Get Current Configuration

```php
<?php

use Enlivy\Enlivy;

$config = Enlivy::toArray();

$config['api_key'];         // '(set)', or null when there is none
$config['client_id'];       // 'oac_xxx'
$config['organization_id']; // 'org_xxx'
$config['api_version'];     // '2026-12-30'
```

`api_key`, `access_token`, `refresh_token`, `client_secret` and `portal_token` answer `(set)` or null, never
their value. The rest is shown as it is.

## Signing In and Managing API Keys

Signing in, registering, resetting a password and verifying an email or phone number happen in the
Enlivy app, not through the API. API keys are created and revoked there too: the
endpoints that manage them accept only a dashboard sign-in, which an API key or OAuth token cannot
obtain.

Every new key names the scopes that limit it, and those never change on a key: more or less reach is a
new key. A key made before scopes were required works as it did until it is replaced. A key with no
end date that nobody uses is removed after 45 days or more, and its owner is told before.
`$client->oauthTokens->me()` answers what the current key holds: `scopes` (null on a key made before
scopes), `organizations` and `expires_at`.

With an API key or OAuth token you can still end the current credential's session:

```php
<?php

$client->authentication->logout();
```

## Security Best Practices

1. **Never commit API keys**: Use environment variables
2. **Rotate keys regularly**: Generate new keys periodically
3. **Use minimal permissions**: Create keys with only needed scopes
4. **Monitor usage**: Review API logs for suspicious activity
5. **Use OAuth for user actions**: API keys are for server-to-server
6. **Restrict to organizations**: Limit each API key to the organizations it needs
