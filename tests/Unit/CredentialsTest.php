<?php

declare(strict_types=1);

namespace Enlivy\Tests\Unit;

use Enlivy\ApiRequestor;
use Enlivy\Auth\ApiKeyAuth;
use Enlivy\Auth\ClientPortalAuth;
use Enlivy\Auth\OAuthAuth;
use Enlivy\Embed\CheckoutEmbed;
use Enlivy\Enlivy;
use Enlivy\EnlivyClient;
use Enlivy\EnlivyPortalClient;
use Enlivy\Exception\AuthenticationException;
use Enlivy\Exception\InvalidArgumentException;
use Enlivy\HttpClient\HttpRequest;
use Enlivy\Tests\Mock\MockHttpClient;
use Enlivy\Util\RequestOptions;
use Enlivy\Webhook\WebhookEvent;
use Enlivy\Webhook\WebhookSignature;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CredentialsTest extends TestCase
{
    private MockHttpClient $http;

    protected function setUp(): void
    {
        Enlivy::reset();
        $this->http = new MockHttpClient();
    }

    protected function tearDown(): void
    {
        Enlivy::reset();
    }

    /** @return list<?string> */
    private function authorizations(): array
    {
        return array_map(static fn(array $request): ?string => $request['headers']['Authorization'] ?? null, $this->http->getRequests());
    }

    public function testAnExplicitAccessTokenIsNotBeatenByAGlobalApiKey(): void
    {
        Enlivy::setApiKey('1|global');

        (new EnlivyClient(['access_token' => 'eat_own', 'organization_id' => 'org_1', 'http_client' => $this->http]))->invoices->list();

        self::assertSame(['Bearer eat_own'], $this->authorizations());
    }

    public function testAClientWithItsOwnAccessTokenNeverRefreshesWithTheGlobalOne(): void
    {
        $told = [];
        Enlivy::configure([
            'access_token' => 'eat_other', 'refresh_token' => 'ert_other', 'client_id' => 'oac_1', 'client_secret' => 'secret',
            'on_token_refresh' => function (string $access) use (&$told): void { $told[] = $access; },
        ]);
        $this->http->addResponse(401, ['message' => 'Unauthenticated.'])->addResponse(200, ['access_token' => 'eat_other_2']);

        try {
            (new EnlivyClient(['access_token' => 'eat_own', 'organization_id' => 'org_1', 'http_client' => $this->http]))->invoices->list();
            self::fail('The call went on as somebody else.');
        } catch (AuthenticationException) {
        }

        self::assertSame(['Bearer eat_own'], $this->authorizations());
        self::assertSame([], $told);
    }

    public function testAPersonsTokensRefreshThroughTheApplicationSetForAll(): void
    {
        $told = [];
        Enlivy::configure([
            'api_key' => '1|global', 'access_token' => 'eat_other', 'refresh_token' => 'ert_other', 'client_id' => 'oac_1', 'client_secret' => 'secret',
            'on_token_refresh' => function (string $access, string $refresh) use (&$told): void { $told[] = [$access, $refresh]; },
        ]);
        $this->http->addResponse(401, [])->addResponse(200, ['access_token' => 'eat_own_2', 'refresh_token' => 'ert_own_2']);

        (new EnlivyClient(['access_token' => 'eat_own', 'refresh_token' => 'ert_own', 'organization_id' => 'org_1', 'http_client' => $this->http]))->invoices->list();

        self::assertSame(['Bearer eat_own', null, 'Bearer eat_own_2'], $this->authorizations());
        self::assertSame(
            ['grant_type' => 'refresh_token', 'refresh_token' => 'ert_own', 'client_id' => 'oac_1', 'client_secret' => 'secret'],
            $this->http->getRequests()[1]['params'],
        );
        self::assertSame([['eat_own_2', 'ert_own_2']], $told);
    }

    public function testAConfigThatNamesTheApplicationAloneUsesTheGlobalTokens(): void
    {
        Enlivy::configure(['access_token' => 'eat_1', 'refresh_token' => 'ert_1', 'client_id' => 'oac_other', 'client_secret' => 'other']);
        $this->http->addResponse(401, [])->addResponse(200, ['access_token' => 'eat_2']);

        (new EnlivyClient(['client_id' => 'oac_1', 'client_secret' => 'secret', 'organization_id' => 'org_1', 'http_client' => $this->http]))->invoices->list();

        self::assertSame(['Bearer eat_1', null, 'Bearer eat_2'], $this->authorizations());
        self::assertSame(['ert_1', 'oac_1', 'secret'], array_values(array_slice($this->http->getRequests()[1]['params'], 1)));
    }

    public function testAClientIdIsNeverPairedWithTheGlobalSecret(): void
    {
        Enlivy::configure(['client_id' => 'oac_other', 'client_secret' => 'other']);
        $this->http->addResponse(401, []);

        try {
            (new EnlivyClient(['access_token' => 'eat_1', 'refresh_token' => 'ert_1', 'client_id' => 'oac_1', 'organization_id' => 'org_1', 'http_client' => $this->http]))->invoices->list();
            self::fail('It was refreshed with the secret of another application.');
        } catch (AuthenticationException) {
            self::assertSame(1, $this->http->getRequestCount());
        }
    }

    public function testTheClientsOwnCallbackIsToldInsteadOfTheGlobalOne(): void
    {
        $told = [];
        Enlivy::setOnTokenRefresh(function () use (&$told): void { $told[] = 'global'; });
        $this->http->addResponse(401, [])->addResponse(200, ['access_token' => 'eat_2']);

        (new EnlivyClient([
            'access_token' => 'eat_1', 'refresh_token' => 'ert_1', 'client_id' => 'oac_1', 'client_secret' => 'secret',
            'on_token_refresh' => function () use (&$told): void { $told[] = 'own'; },
            'organization_id' => 'org_1', 'http_client' => $this->http,
        ]))->invoices->list();

        self::assertSame(['own'], $told);
    }

    public function testAConfigThatNamesNoCredentialUsesTheGlobalOnes(): void
    {
        $told = [];
        Enlivy::configure([
            'access_token' => 'eat_1', 'refresh_token' => 'ert_1', 'client_id' => 'oac_1', 'client_secret' => 'secret',
            'on_token_refresh' => function (string $access, string $refresh) use (&$told): void { $told[] = [$access, $refresh]; },
        ]);
        $this->http->addResponse(401, [])->addResponse(200, ['access_token' => 'eat_2', 'refresh_token' => 'ert_2']);

        (new EnlivyClient(['organization_id' => 'org_1', 'http_client' => $this->http]))->invoices->list();

        self::assertSame(['Bearer eat_1', null, 'Bearer eat_2'], $this->authorizations());
        self::assertSame([['eat_2', 'ert_2']], $told);
    }

    public function testAnIncompleteConfigIsNotCompletedFromTheGlobals(): void
    {
        Enlivy::setApiKey('1|global');

        $this->expectException(InvalidArgumentException::class);

        new EnlivyClient(['refresh_token' => 'ert_own']);
    }

    /** @param callable(): mixed $make */
    #[DataProvider('credentialsNamedAsNull')]
    public function testACredentialNamedAsNullIsNeverReplacedByAGlobalOne(callable $make, string $message): void
    {
        Enlivy::configure(['api_key' => '1|global', 'access_token' => 'eat_other', 'refresh_token' => 'ert_other', 'portal_token' => 'p_other']);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage($message);

        $make();
    }

    /** @return iterable<string, array{callable(): mixed, string}> */
    public static function credentialsNamedAsNull(): iterable
    {
        foreach (['null' => null, 'empty' => ''] as $form => $value) {
            foreach (['api_key', 'access_token', 'refresh_token'] as $name) {
                yield "{$name} {$form}" => [static fn() => new EnlivyClient([$name => $value]), self::NOTHING_GIVEN . self::NAMED_AS_NULL];
            }

            yield "portal_token {$form}" => [static fn() => new EnlivyPortalClient(['portal_token' => $value]), self::NO_PORTAL_TOKEN . self::NAMED_AS_NULL];
        }
    }

    private const string NOTHING_GIVEN = 'You must provide either "api_key" or "access_token" in the client configuration or via Enlivy::setApiKey()/Enlivy::setAccessToken().';

    private const string NO_PORTAL_TOKEN = 'You must provide "portal_token" in the client configuration or via Enlivy::setPortalToken().';

    private const string NAMED_AS_NULL = ' A credential named in the configuration counts as given, also as null: leave the key out to use the one set globally.';

    public function testAClientGivenNothingAnywhereSaysHowToGiveIt(): void
    {
        foreach ([
            self::NOTHING_GIVEN => [static fn() => new EnlivyClient(), static fn() => new EnlivyClient(['refresh_token' => 'ert_1', 'client_id' => null])],
            self::NO_PORTAL_TOKEN => [static fn() => new EnlivyPortalClient()],
        ] as $message => $calls) {
            foreach ($calls as $make) {
                try {
                    $make();
                    self::fail('It was made.');
                } catch (InvalidArgumentException $e) {
                    self::assertSame($message, $e->getMessage());
                }
            }
        }
    }

    public function testACredentialNamedAsNullSpeaksOfAGlobalOneOnlyWhenOneIsSet(): void
    {
        $person = static fn() => new EnlivyClient(['api_key' => null]);
        $portal = static fn() => new EnlivyPortalClient(['portal_token' => null]);

        foreach ([
            [[], $person, self::NOTHING_GIVEN],
            [[], $portal, self::NO_PORTAL_TOKEN],
            [['portal_token' => 'p_1', 'client_id' => 'oac_1'], $person, self::NOTHING_GIVEN],
            [['api_key' => '1|global'], $portal, self::NO_PORTAL_TOKEN],
            [['api_key' => '1|global'], $person, self::NOTHING_GIVEN . self::NAMED_AS_NULL],
            [['access_token' => 'eat_1'], $person, self::NOTHING_GIVEN . self::NAMED_AS_NULL],
            [['refresh_token' => 'ert_1'], $person, self::NOTHING_GIVEN . self::NAMED_AS_NULL],
            [['refresh_token' => 'ert_1'], static fn() => new EnlivyClient(), self::NOTHING_GIVEN],
            [['portal_token' => 'p_1'], $portal, self::NO_PORTAL_TOKEN . self::NAMED_AS_NULL],
        ] as [$global, $make, $message]) {
            Enlivy::reset();
            Enlivy::configure($global);

            try {
                $make();
                self::fail('It was made.');
            } catch (InvalidArgumentException $e) {
                self::assertSame($message, $e->getMessage(), implode(',', array_keys($global)));
            }
        }
    }

    public function testAnApplicationNamedAsNullIsNeverReplacedByTheGlobalOne(): void
    {
        Enlivy::configure(['client_id' => 'oac_other', 'client_secret' => 'other']);

        foreach (['client_id', 'client_secret'] as $name) {
            $this->http->reset();
            $this->http->addResponse(401, []);

            try {
                (new EnlivyClient(['access_token' => 'eat_1', 'refresh_token' => 'ert_1', $name => null, 'organization_id' => 'org_1', 'http_client' => $this->http]))->invoices->list();
                self::fail('It was refreshed through another application.');
            } catch (AuthenticationException) {
                self::assertSame(1, $this->http->getRequestCount());
            }
        }
    }

    public function testASerializedListCarriesNoHeaderOfItsCall(): void
    {
        $client = new EnlivyClient(['api_key' => '1|test_token', 'organization_id' => 'org_1', 'http_client' => $this->http]);

        $list = $client->invoices->list([], new RequestOptions(headers: ['Authorization' => 'Bearer TOPSECRET']));

        self::assertStringNotContainsString('TOPSECRET', serialize($list));
    }

    /** @param callable(): mixed $call */
    #[DataProvider('refusalsThatHoldASecret')]
    public function testARefusalsTraceHoldsNoSecret(callable $call): void
    {
        $before = ini_set('zend.exception_ignore_args', '0');

        try {
            $call();
            self::fail('It was not refused.');
        } catch (InvalidArgumentException $e) {
            $frames = array_filter($e->getTrace(), static fn(array $frame): bool => ($frame['class'] ?? '') !== self::class);

            self::assertArrayHasKey('args', $e->getTrace()[0]);
            self::assertStringNotContainsString('TOPSECRET', print_r(array_slice($frames, 0, (int) array_search('PHPUnit\\Framework\\TestCase', array_column($frames, 'class'), true)), true));
        } finally {
            ini_set('zend.exception_ignore_args', (string) $before);
        }
    }

    /** @return iterable<string, array{callable(): mixed}> */
    public static function refusalsThatHoldASecret(): iterable
    {
        $secrets = ['TOPSECRET', 'whsec_TOPSECRET'];
        $client = static fn(): EnlivyClient => new EnlivyClient(['api_key' => 'TOPSECRET', 'organization_id' => 'org_1', 'http_client' => new MockHttpClient()]);

        yield 'a webhook event' => [static fn() => WebhookEvent::fromRequest('{}', [], $secrets)];
        yield 'webhook headers' => [static fn() => WebhookSignature::verifyHeaders('{}', [], $secrets)];
        yield 'webhook headers missing' => [static fn() => WebhookEvent::fromRequest('{}', [], 'TOPSECRET')];
        yield 'a value beside one no query can carry' => [static fn() => $client()->getRequestor()->request('GET', '/x', ['q' => (object) ['a' => 'TOPSECRET', 'b' => static fn() => 1]])];
        yield 'an upload of a path' => [static fn() => $client()->getRequestor()->request('POST', '/x', ['a' => ['b' => 'TOPSECRET', 'c' => new \SplFileInfo(__FILE__)]])];
        yield 'an upload of a path in a collection' => [static fn() => $client()->getRequestor()->request('POST', '/x', ['a' => new \ArrayObject(['b' => 'TOPSECRET', 'c' => new \SplFileInfo(__FILE__)])])];
        yield 'a request with a body and an upload' => [static fn() => new HttpRequest('POST', 'https://x/?q=TOPSECRET', ['Authorization' => 'TOPSECRET'], 'TOPSECRET', ['a' => 'TOPSECRET'])];
        yield 'a header that would start another' => [static fn() => (new HttpRequest('GET', 'https://x'))->withHeader('X-A', "TOPSECRET\n")];
        yield 'a call of a path that is refused' => [static fn() => $client()->rawRequest('GET', 'x', ['a' => 'TOPSECRET'])];
        yield 'a call of a portal path that is refused' => [static fn() => (new EnlivyPortalClient(['portal_token' => 'TOPSECRET']))->rawRequest('GET', 'x', ['a' => 'TOPSECRET'])];
        yield 'an older webhook signature' => [static fn() => WebhookEvent::constructFrom('{}', 'x', 'TOPSECRET')];
        yield 'a client' => [static fn() => new EnlivyClient(['api_key' => 'TOPSECRET', 'api_version' => 'x'])];
        yield 'a portal client' => [static fn() => new EnlivyPortalClient(['portal_token' => 'TOPSECRET', 'api_version' => 'x'])];
        yield 'an API base set for every client' => [static fn() => Enlivy::setApiBase('https://u:TOPSECRET@api.example.com?x=1')];
        yield 'an API base of a client' => [static fn() => new EnlivyClient(['api_key' => 'TOPSECRET', 'api_base' => 'https://u:TOPSECRET@api.example.com?x=1'])];
        yield 'a checkout' => [static fn() => new CheckoutEmbed('not a URL', 'TOPSECRET', 'org_bp_1')];
        yield 'an upload' => [static fn() => $client()->getRequestor()->request('POST', '/x', ['file' => new \CURLStringFile('a', 'a.txt'), 'b' => new \stdClass(), 'c' => ['TOPSECRET']], new RequestOptions(headers: ['X-Note' => 'a']))];
    }

    /** @param array<string, mixed> $params */
    #[DataProvider('valuesThatThrowWhenRead')]
    public function testWhatAValueThrowsWhenReadPassesOnWithNoSecretInItsTrace(string $method, array $params): void
    {
        $before = ini_set('zend.exception_ignore_args', '0');
        $client = new EnlivyClient(['api_key' => 'k', 'organization_id' => 'org_1', 'http_client' => $this->http]);

        try {
            $client->getRequestor()->request($method, '/x', $params);
            self::fail('It was sent.');
        } catch (\RuntimeException $e) {
            $frames = array_filter($e->getTrace(), static fn(array $frame): bool => str_starts_with($frame['class'] ?? '', 'Enlivy\\') && !str_starts_with($frame['class'], 'Enlivy\\Tests\\'));

            self::assertSame('its own', $e->getMessage());
            self::assertGreaterThan(2, count($frames));
            self::assertArrayHasKey('args', $frames[array_key_first($frames)]);
            self::assertStringNotContainsString('TOPSECRET', print_r($frames, true));
            self::assertSame(0, $this->http->getRequestCount());
        } finally {
            ini_set('zend.exception_ignore_args', (string) $before);
        }
    }

    /** @return iterable<string, array{string, array<string, mixed>}> */
    public static function valuesThatThrowWhenRead(): iterable
    {
        $collection = new class ('TOPSECRET') implements \IteratorAggregate {
            public function __construct(public string $secret) {}

            public function getIterator(): \Iterator
            {
                throw new \RuntimeException('its own');
            }
        };
        $text = new class ('TOPSECRET') implements \IteratorAggregate, \Stringable {
            public function __construct(public string $secret) {}

            public function getIterator(): \Iterator
            {
                return new \EmptyIterator();
            }

            public function __toString(): string
            {
                throw new \RuntimeException('its own');
            }
        };
        $json = new class ('TOPSECRET') implements \JsonSerializable {
            public function __construct(public string $secret) {}

            public function jsonSerialize(): never
            {
                throw new \RuntimeException('its own');
            }
        };

        yield 'a collection in a query' => ['GET', ['q' => $collection]];
        yield 'a text in a query' => ['GET', ['q' => $text]];
        yield 'a collection in a body' => ['POST', ['a' => [$collection, 'TOPSECRET']]];
        yield 'an object that writes its own JSON' => ['POST', ['a' => new \ArrayObject([$json])]];
        yield 'a text beside a file' => ['POST', ['file' => new \CURLStringFile('a', 'a.txt'), 'rows' => [['TOPSECRET', $text]]]];
        yield 'an iterator that throws on its second item' => ['POST', ['a' => (static function (): \Generator {
            yield 'TOPSECRET';
            throw new \RuntimeException('its own');
        })()]];
    }

    /** @param callable(MockHttpClient): mixed $make */
    #[DataProvider('holdersOfASecret')]
    public function testNoDumpOfWhatHoldsASecretShowsIt(callable $make): void
    {
        $holder = $make($this->http);
        ob_start();
        var_dump($holder);

        $dumps = [print_r($holder, true), ob_get_clean(), @var_export($holder, true), serialize($holder), json_encode($holder)];

        foreach ($dumps as $dump) {
            self::assertStringNotContainsString('TOPSECRET', $dump);
        }
    }

    /** @return iterable<string, array{callable(MockHttpClient): mixed}> */
    public static function holdersOfASecret(): iterable
    {
        $oauth = ['access_token' => 'eat_TOPSECRET', 'refresh_token' => 'ert_TOPSECRET', 'client_id' => 'oac_1', 'client_secret' => 'TOPSECRET'];
        $client = static fn(array $credentials, MockHttpClient $http): EnlivyClient => new EnlivyClient($credentials + ['organization_id' => 'org_1', 'http_client' => $http]);

        yield 'a client with a key' => [static fn(MockHttpClient $http) => $client(['api_key' => '1|TOPSECRET'], $http)];
        yield 'a client with OAuth' => [static fn(MockHttpClient $http) => $client($oauth, $http)];
        yield 'a portal client' => [static fn() => new EnlivyPortalClient(['portal_token' => 'TOPSECRET'])];
        yield 'a requestor' => [static fn(MockHttpClient $http): ApiRequestor => $client($oauth, $http)->getRequestor()];
        yield 'a service' => [static fn(MockHttpClient $http) => $client($oauth, $http)->invoices];
        yield 'an API key handler' => [static fn() => new ApiKeyAuth('1|TOPSECRET')];
        yield 'an OAuth handler' => [static fn() => new OAuthAuth('eat_TOPSECRET', 'ert_TOPSECRET', 'oac_1', 'TOPSECRET')];
        yield 'an OAuth handler with a callback' => [static fn() => new OAuthAuth('eat_TOPSECRET', 'ert_TOPSECRET', 'oac_1', 'TOPSECRET', onTokenRefresh: static fn() => null)];
        yield 'a portal handler' => [static fn() => new ClientPortalAuth('TOPSECRET')];
        yield 'the global settings' => [static function () use ($oauth): array {
            Enlivy::configure($oauth + ['api_key' => '1|TOPSECRET', 'portal_token' => 'TOPSECRET']);

            return Enlivy::toArray();
        }];
        yield 'a list' => [static function (MockHttpClient $http) use ($client, $oauth): \Enlivy\Collection {
            $list = new \Enlivy\Collection();
            $list->setRequestContext($client($oauth, $http)->getRequestor(), 'GET', '/invoices', [], null, null);

            return $list;
        }];
    }

    public function testAListKeepsItsDataWhenSerializedAndSaysItNeedsAClientToPage(): void
    {
        $this->http->addResponse(200, [
            'data' => [['id' => 'org_inv_1']],
            'meta' => ['pagination' => ['total' => 2, 'per_page' => 1, 'current_page' => 1, 'total_pages' => 2]],
        ]);
        $client = new EnlivyClient(['api_key' => '1|test_token', 'organization_id' => 'org_1', 'http_client' => $this->http]);

        $restored = unserialize(serialize($client->invoices->list()));

        self::assertInstanceOf(\Enlivy\Organization\Invoice::class, $restored->first());
        self::assertSame(['org_inv_1', 2], [$restored->first()->id, $restored->getTotalCount()]);

        $pages = $restored->autoPagingIterator();
        self::assertSame('org_inv_1', $pages->current()->id);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('client');
        $pages->next();
    }

    public function testAListSerializedByAnEarlierReleaseIsStillRead(): void
    {
        $restored = unserialize('O:17:"Enlivy\Collection":1:{s:9:"' . "\0*\0" . 'values";a:1:{s:4:"data";a:1:{i:0;O:27:"Enlivy\Organization\Invoice":1:{s:9:"' . "\0*\0" . 'values";a:1:{s:2:"id";s:9:"org_inv_1";}}}}}');

        self::assertSame('org_inv_1', $restored->first()->id);
    }

    public function testAnUnserializedClientSaysItsCredentialsAreGone(): void
    {
        $client = unserialize(serialize(new EnlivyClient(['api_key' => '1|test_token', 'organization_id' => 'org_1'])));

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('credentials');

        $client->invoices->list();
    }

    public function testAnExceptionsTraceHoldsNoCredential(): void
    {
        $before = ini_set('zend.exception_ignore_args', '0');

        try {
            $client = new EnlivyClient([
                'access_token' => 'eat_TOPSECRET', 'refresh_token' => 'ert_TOPSECRET', 'client_id' => 'oac_1', 'client_secret' => 'TOPSECRET',
                'organization_id' => 'org_1', 'api_base' => 'http://127.0.0.1:1', 'max_retries' => 0,
            ]);

            foreach ([
                static fn() => $client->invoices->list(),
                static fn() => $client->invoices->download('org_inv_1'),
                static fn() => $client->oauthTokens->create(['grant_type' => 'refresh_token', 'client_secret' => 'TOPSECRET']),
                static fn() => (new OAuthAuth('eat_TOPSECRET', 'ert_TOPSECRET', 'oac_1', 'TOPSECRET', 'http://127.0.0.1:1'))->refreshAccessToken(),
            ] as $call) {
                try {
                    $call();
                    self::fail('Nothing listens there.');
                } catch (\Enlivy\Exception\ApiConnectionException $e) {
                    self::assertNotEmpty($e->getTrace()[0]['args']);
                    foreach ($e->getTrace() as $frame) {
                        if (($frame['class'] ?? '') === self::class) {
                            break;
                        }

                        self::assertStringNotContainsString('TOPSECRET', print_r($frame, true));
                    }
                }
            }
        } finally {
            ini_set('zend.exception_ignore_args', (string) $before);
        }
    }

    public function testTheGlobalSettingsSayWhichCredentialsAreSet(): void
    {
        Enlivy::setApiKey('1|test_token');

        $settings = Enlivy::toArray();

        self::assertSame(['(set)', null], [$settings['api_key'], $settings['access_token']]);
        self::assertArrayHasKey('portal_token', $settings);
    }
}
