<?php

declare(strict_types=1);

namespace Enlivy\Tests\Unit;

use Enlivy\Auth\OAuthAuth;
use Enlivy\Enlivy;
use Enlivy\EnlivyClient;
use Enlivy\EnlivyPortalClient;
use Enlivy\Exception\AuthenticationException;
use Enlivy\Exception\InvalidArgumentException;
use Enlivy\Exception\RateLimitException;
use Enlivy\Exception\ServerException;
use Enlivy\Tests\Mock\MockHttpClient;
use Enlivy\Tests\Mock\Sleeps;
use Enlivy\Util\RequestOptions;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class RequestPipelineTest extends TestCase
{
    private const array OAUTH = ['access_token' => 'eat_1', 'refresh_token' => 'ert_1', 'client_id' => 'oac_1', 'client_secret' => 'secret'];

    private MockHttpClient $http;

    protected function setUp(): void
    {
        Enlivy::reset();
        Sleeps::$seconds = [];
        $this->http = new MockHttpClient();
    }

    protected function tearDown(): void
    {
        Enlivy::reset();
    }

    private function client(array $config = ['api_key' => '1|test_token']): EnlivyClient
    {
        return new EnlivyClient($config + ['organization_id' => 'org_1', 'http_client' => $this->http]);
    }

    private function sent(int $request, string $header): ?string
    {
        return array_change_key_case($this->http->getRequests()[$request]['headers'])[strtolower($header)] ?? null;
    }

    #[DataProvider('headersThatWouldStartAnother')]
    public function testAHeaderThatWouldStartAnotherIsRefused(RequestOptions $options): void
    {
        try {
            $this->client()->invoices->list([], $options);
            self::fail('It was sent.');
        } catch (InvalidArgumentException) {
            self::assertSame(0, $this->http->getRequestCount());
        }
    }

    /** @return iterable<string, array{RequestOptions}> */
    public static function headersThatWouldStartAnother(): iterable
    {
        yield 'a key with a line break' => [new RequestOptions(idempotencyKey: "a\r\nX-Injected: 1")];
        yield 'a locale with a line feed' => [new RequestOptions(locale: "en\nX: 1")];
        yield 'a header value' => [new RequestOptions(headers: ['X-Note' => "a\rb"])];
        yield 'a header name' => [new RequestOptions(headers: ["X-Note: 1\r\nX-Injected" => 'a'])];
        yield 'an empty header name' => [new RequestOptions(headers: ['' => 'a'])];
        yield 'a null byte' => [new RequestOptions(headers: ['X-Note' => "a\0"])];
    }

    public function testATokenWithALineBreakIsRefused(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Authorization');

        $this->client(['api_key' => "1|a\r\nX: 1"])->invoices->list();
    }

    public function testADownloadIsRetriedAndRefreshesItsTokenAsEveryRequestDoes(): void
    {
        $this->http
            ->addResponse(503, [])
            ->addResponse(401, [])
            ->addResponse(200, ['access_token' => 'eat_2', 'refresh_token' => 'ert_2'])
            ->addRawResponse(200, '%PDF-1.7');

        self::assertSame('%PDF-1.7', $this->client(self::OAUTH)->invoices->download('org_inv_1')->contents);
        self::assertSame('Bearer eat_2', $this->sent(3, 'Authorization'));
    }

    public function testATokenIsRefreshedOncePerCall(): void
    {
        $this->http
            ->addResponse(401, [])
            ->addResponse(200, ['access_token' => 'eat_2'])
            ->addResponse(503, [])
            ->addResponse(401, []);

        try {
            $this->client(self::OAUTH)->invoices->list();
            self::fail('A refused token was accepted.');
        } catch (AuthenticationException) {
            self::assertSame(4, $this->http->getRequestCount());
        }
    }

    public function testATokenGivenForOneCallIsNotTheClientsToRenew(): void
    {
        $this->http->addResponse(401, []);

        try {
            $this->client(self::OAUTH)->invoices->list([], new RequestOptions(headers: ['authorization' => 'Bearer other']));
            self::fail('A refused token was accepted.');
        } catch (AuthenticationException) {
            self::assertSame(1, $this->http->getRequestCount());
        }
    }

    public function testARefusedRefreshIsNoRefreshWhateverItsBody(): void
    {
        $this->http->addResponse(401, ['message' => 'Unauthenticated.'])->addResponse(400, ['access_token' => 'eat_2']);

        $this->expectException(AuthenticationException::class);
        $this->expectExceptionMessage('Unauthenticated.');

        $this->client(self::OAUTH)->invoices->list();
    }

    /** @param callable(object): mixed $callback */
    #[DataProvider('callbacks')]
    public function testAHandlerTakesEveryCallableAfterItWasMade(callable $callback): void
    {
        self::$told = [];
        $this->http->addResponse(200, ['access_token' => 'eat_2']);
        $handler = new OAuthAuth('eat_1', 'ert_1', 'oac_1', 'secret', 'https://api.enlivy.com/oauth/token', $this->http);

        $handler->onTokenRefresh($callback);
        $handler->refreshAccessToken();

        self::assertSame([['eat_2', 'ert_1']], self::$told);
    }

    /** @param callable(EnlivyClient, RequestOptions): mixed $write */
    #[DataProvider('writes')]
    public function testABlankIdempotencyKeyIsRefused(callable $write): void
    {
        foreach (['', '  ', "\t", "\u{A0}"] as $key) {
            foreach ([
                new RequestOptions(idempotencyKey: $key),
                new RequestOptions(headers: ['Idempotency-Key' => $key]),
                new RequestOptions(headers: ['idempotency-KEY' => $key]),
                new RequestOptions(idempotencyKey: 'k', headers: ['idempotency-key' => $key]),
                new RequestOptions(idempotencyKey: $key, headers: ['idempotency-key' => 'k']),
            ] as $options) {
                try {
                    $write($this->client(), $options);
                    self::fail('It was sent with no key.');
                } catch (InvalidArgumentException $e) {
                    self::assertStringContainsString('idempotency key', $e->getMessage());
                    self::assertSame(0, $this->http->getRequestCount());
                }
            }
        }
    }

    /** @param callable(EnlivyClient, RequestOptions): mixed $write */
    #[DataProvider('writes')]
    public function testAWriteWithNoKeyIsNotRepeated(callable $write): void
    {
        $this->http->addResponse(503, []);

        try {
            $write($this->client(), new RequestOptions(headers: ['X-Note' => 'a']));
            self::fail('It was sent again with no key.');
        } catch (ServerException) {
            self::assertSame(1, $this->http->getRequestCount());
        }
    }

    /** @param callable(EnlivyClient, RequestOptions): mixed $write */
    #[DataProvider('writes')]
    public function testAWriteWhoseKeyIsGivenAsAHeaderIsRepeatedWithIt(callable $write): void
    {
        $this->http->addResponse(503, [])->addResponse(200, ['data' => ['id' => 'org_inv_1']]);

        $write($this->client(), new RequestOptions(headers: ['idempotency-key' => 'k']));

        self::assertSame(['k', 'k'], [$this->sent(0, 'Idempotency-Key'), $this->sent(1, 'Idempotency-Key')]);
    }

    /** @return iterable<string, array{callable(EnlivyClient, RequestOptions): mixed}> */
    public static function writes(): iterable
    {
        yield 'a create' => [static fn(EnlivyClient $c, RequestOptions $o) => $c->invoices->create(['currency' => 'EUR'], $o)];
        yield 'a delete' => [static fn(EnlivyClient $c, RequestOptions $o) => $c->invoices->delete('org_inv_1', [], $o)];
    }

    public function testThePortalClientTakesTheSameSettings(): void
    {
        $portal = fn(array $config): EnlivyPortalClient => new EnlivyPortalClient($config + ['portal_token' => 'p', 'organization_id' => 'org_1', 'http_client' => $this->http]);
        $this->http->addResponse(503, [], ['Retry-After' => '3']);

        try {
            $portal(['api_version' => '2027-01-15', 'max_retry_after' => 2])->invoices->list();
            self::fail('It waited longer than it may.');
        } catch (ServerException) {
            self::assertSame(['2027-01-15', 1], [$this->sent(0, 'Enlivy-Version'), $this->http->getRequestCount()]);
        }

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('version');
        $portal(['api_version' => '2027-1-15']);
    }

    /** @param callable(string): mixed $use */
    #[DataProvider('placesOfAnApiBase')]
    public function testAnApiBaseIsAnHttpUrlWithNoQueryAndNoFragment(callable $use): void
    {
        foreach (['https://api.enlivy.com', 'http://127.0.0.1:8000/', 'http://my_api.localhost/base', 'HTTPS://api.example.com'] as $base) {
            $use($base);
        }

        foreach (['', 'api.enlivy.com', 'ftp://api.enlivy.com', 'https://', 'https://api.enlivy.com?x=1', 'https://api.enlivy.com/#f', "https://api.enlivy.com\n", 'https://api.enlivy.com/a b', 'https://api.example.com/v1?x=1'] as $base) {
            try {
                $use($base);
                self::fail("\"{$base}\" was taken.");
            } catch (InvalidArgumentException $e) {
                self::assertStringContainsString('API base', $e->getMessage());
            }
        }
    }

    /** @return iterable<string, array{callable(string): mixed}> */
    public static function placesOfAnApiBase(): iterable
    {
        yield 'a client' => [static fn(string $base) => new EnlivyClient(['api_key' => '1|test_token', 'api_base' => $base])];
        yield 'a portal client' => [static fn(string $base) => new EnlivyPortalClient(['portal_token' => 'p', 'api_base' => $base])];
        yield 'every client' => [static fn(string $base) => Enlivy::setApiBase($base)];
    }

    public function testAGeneratorOfFilesIsSentAgainAfterARefresh(): void
    {
        $file = new \CURLStringFile('DATA', 'a.txt');
        $this->http->addResponse(401, [])->addResponse(200, ['access_token' => 'eat_2'])->addResponse(200, ['data' => ['id' => 'org_file_1']]);

        $this->client(self::OAUTH)->files->create(['files' => (static function () use ($file): \Generator {
            yield $file;
        })()]);

        self::assertSame([['files[0]' => $file], ['files[0]' => $file]], [$this->http->getRequests()[0]['request']->multipart, $this->http->getRequests()[2]['request']->multipart]);
    }

    public function testARefreshStatesWhatEveryRequestStates(): void
    {
        $this->http->addResponse(401, [])->addResponse(200, ['access_token' => 'eat_2'])->addResponse(200, ['data' => []]);

        $this->client(self::OAUTH + ['api_version' => '2027-01-15'])->invoices->list();

        self::assertStringEndsWith('/oauth/token', $this->http->getRequests()[1]['url']);
        self::assertSame('Enlivy/PhpSDK/' . Enlivy::VERSION, $this->sent(1, 'User-Agent'));
        self::assertSame('2027-01-15', $this->sent(1, 'Enlivy-Version'));
        self::assertNull($this->sent(1, 'Authorization'));
    }

    /** @param class-string<\Throwable> $exception */
    #[DataProvider('passingFailures')]
    public function testARefreshThatFailsForNowSaysSo(int $status, string $exception): void
    {
        $this->http->addResponse(401, ['message' => 'Unauthenticated.', 'error' => ['code' => 'invalid_token']])->addResponse($status, ['message' => 'Later.'], ['Retry-After' => '1']);

        try {
            $this->client(self::OAUTH)->invoices->create([]);
            self::fail('The call went on with no token.');
        } catch (RateLimitException|ServerException $e) {
            self::assertSame([$exception, $status, 'The token refresh failed: Later.', null], [$e::class, $e->getStatusCode(), $e->getMessage(), $e->getRefusalCode()]);
            self::assertSame(2, $this->http->getRequestCount());
        }
    }

    #[DataProvider('passingFailures')]
    public function testAReadIsRepeatedWhenItsRefreshFailedForNow(int $status): void
    {
        $this->http->addResponse(401, [])->addResponse($status, [], ['Retry-After' => '1'])
            ->addResponse(401, [])->addResponse(200, ['access_token' => 'eat_2'])->addResponse(200, ['data' => []]);

        $this->client(self::OAUTH)->invoices->list();

        self::assertSame(['Bearer eat_1', null, 'Bearer eat_1', null, 'Bearer eat_2'], array_map(fn(int $request): ?string => $this->sent($request, 'Authorization'), range(0, 4)));
        self::assertEqualsWithDelta([1.0], Sleeps::$seconds, 0.3);
    }

    /** @return iterable<string, array{int, class-string<\Throwable>}> */
    public static function passingFailures(): iterable
    {
        yield 'too many requests' => [429, RateLimitException::class];
        yield 'a server error' => [500, ServerException::class];
        yield 'a gateway with nobody behind it' => [503, ServerException::class];
    }

    #[DataProvider('answersWithNoToken')]
    public function testARefreshThatAnswersNoTokenIsAFailedRefresh(array $answer): void
    {
        $this->http->addResponse(401, ['message' => 'Unauthenticated.'])->addResponse(200, $answer);
        $client = $this->client(self::OAUTH);

        try {
            $client->invoices->list();
            self::fail('The call went on with no token.');
        } catch (AuthenticationException $e) {
            self::assertSame('Unauthenticated.', $e->getMessage());
            self::assertSame(2, $this->http->getRequestCount());
        }
    }

    /** @return iterable<string, array{array<string, mixed>}> */
    public static function answersWithNoToken(): iterable
    {
        yield 'none' => [['token_type' => 'Bearer']];
        yield 'an empty one' => [['access_token' => '']];
        yield 'one that is no text' => [['access_token' => ['a']]];
    }

    /** @param callable(object): mixed $callback */
    #[DataProvider('callbacks')]
    public function testEveryCallableIsToldOfARefresh(callable $callback): void
    {
        self::$told = [];

        foreach (['own', 'global'] as $place) {
            $this->http->reset();
            $this->http->addResponse(401, [])->addResponse(200, ['access_token' => 'eat_2'])->addResponse(200, ['data' => []]);
            Enlivy::setOnTokenRefresh($place === 'global' ? $callback : null);
            Enlivy::configure($place === 'global' ? self::OAUTH : []);

            $this->client($place === 'own' ? self::OAUTH + ['on_token_refresh' => $callback] : [])->invoices->list();
        }

        self::assertSame([['eat_2', 'ert_1'], ['eat_2', 'ert_1']], self::$told);
    }

    /** @var list<array{string, string}> */
    private static array $told = [];

    /** @return iterable<string, array{callable}> */
    public static function callbacks(): iterable
    {
        yield 'an array' => [[self::class, 'store']];
        yield 'a string' => [self::class . '::store'];
        yield 'a closure' => [self::store(...)];
        yield 'an invokable object' => [new class {
            public function __invoke(string $access, string $refresh): void
            {
                RequestPipelineTest::store($access, $refresh);
            }
        }];
    }

    public static function store(string $access, string $refresh): void
    {
        self::$told[] = [$access, $refresh];
    }

    /** @param array<string, string> $headers */
    #[DataProvider('statedWaits')]
    public function testAStatedWaitIsNeverCutShort(int $status, array $headers, float $atLeast, float $atMost): void
    {
        $this->http->addResponse($status, [], $headers)->addResponse(200, ['data' => []]);

        $this->client()->invoices->list();

        self::assertCount(1, Sleeps::$seconds);
        self::assertGreaterThanOrEqual($atLeast, Sleeps::$seconds[0]);
        self::assertLessThanOrEqual($atMost, Sleeps::$seconds[0]);
    }

    /** @return iterable<string, array{int, array<string, string>, float, float}> */
    public static function statedWaits(): iterable
    {
        yield 'none stated' => [429, [], 0.25, 0.5];
        yield 'seconds' => [429, ['Retry-After' => '20'], 20.0, 20.0];
        yield 'the ceiling itself, on a server error' => [503, ['retry-after' => '30'], 30.0, 30.0];
        yield 'a date' => [429, ['Retry-After' => gmdate('D, d M Y H:i:s', time() + 15) . ' GMT'], 5.0, 15.0];
        yield 'a date gone by' => [429, ['Retry-After' => 'Wed, 21 Oct 2015 07:28:00 GMT'], 0.25, 0.5];
        yield 'an empty header' => [429, ['Retry-After' => ''], 0.25, 0.5];
    }

    public function testAWaitOverTheCeilingIsTheCallersToMake(): void
    {
        $this->http->addResponse(429, [], ['Retry-After' => '31']);

        try {
            $this->client()->invoices->list();
            self::fail('It was retried early.');
        } catch (RateLimitException $e) {
            self::assertSame([31, 1, []], [$e->retryAfter(), $this->http->getRequestCount(), Sleeps::$seconds]);
        }

        $this->http->reset();
        $this->http->addResponse(503, [], ['Retry-After' => '3']);

        $this->expectException(ServerException::class);
        $this->client(['api_key' => '1|test_token', 'max_retry_after' => 2])->invoices->list();
    }

    #[DataProvider('unreadableWaits')]
    public function testAWaitThatCannotBeReadIsNotGuessed(string $wait): void
    {
        $this->http->addResponse(429, [], ['Retry-After' => $wait]);

        try {
            $this->client()->invoices->list();
            self::fail('It was retried.');
        } catch (RateLimitException $e) {
            self::assertSame([null, 1, []], [$e->retryAfter(), $this->http->getRequestCount(), Sleeps::$seconds]);
        }
    }

    /** @return iterable<string, array{string}> */
    public static function unreadableWaits(): iterable
    {
        yield 'words' => ['soon'];
        yield 'more than any number holds' => ['1e400'];
        yield 'twenty digits' => ['99999999999999999999'];
        yield 'a number below zero' => ['-5'];
    }

    public function testTheCeilingIsSetForEveryClient(): void
    {
        Enlivy::configure(['max_retry_after' => 60]);
        $this->http->addResponse(429, [], ['Retry-After' => '60'])->addResponse(200, ['data' => []]);

        $this->client()->invoices->list();

        self::assertEquals([60], Sleeps::$seconds);
    }

    public function testTheWaitOfARateLimitIsReadFromADateToo(): void
    {
        $e = new RateLimitException('x', 429, headers: ['retry-after' => gmdate('D, d M Y H:i:s', time() + 90) . ' GMT']);

        self::assertEqualsWithDelta(90, $e->retryAfter(), 2);
        self::assertNull((new RateLimitException('x', 429))->retryAfter());
    }

    public function testACallersHeaderReplacesTheDefaultInAnyLetterCase(): void
    {
        $this->client()->invoices->list([], new RequestOptions(headers: ['enlivy-version' => '2027-01-15', 'ACCEPT' => 'text/csv']));

        $names = array_map(strtolower(...), array_keys($this->http->getLastRequest()['headers']));

        self::assertSame($names, array_unique($names));
        self::assertSame(['2027-01-15', 'text/csv'], [$this->sent(0, 'Enlivy-Version'), $this->sent(0, 'Accept')]);
    }

    public function testTheVersionIsChosenOnceForAClientOrForAll(): void
    {
        $this->client()->invoices->list();
        Enlivy::setApiVersion('2027-01-15');
        $this->client()->invoices->list();
        $this->client(['api_key' => '1|test_token', 'api_version' => '2027-02-20'])->invoices->list();

        self::assertSame(
            [Enlivy::API_VERSION, '2027-01-15', '2027-02-20'],
            array_map(fn(int $request): ?string => $this->sent($request, 'Enlivy-Version'), [0, 1, 2]),
        );
    }

    #[DataProvider('valuesThatAreNoVersion')]
    public function testAVersionIsADate(string $version): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->client(['api_key' => '1|test_token', 'api_version' => $version]);
    }

    /** @return iterable<string, array{string}> */
    public static function valuesThatAreNoVersion(): iterable
    {
        yield 'empty' => [''];
        yield 'a number' => ['5'];
        yield 'another order' => ['30-12-2026'];
        yield 'a line feed at the end' => ["2026-12-30\n"];
    }

    /** @param callable(EnlivyClient, list<string>): object $reorder */
    #[DataProvider('reorders')]
    public function testAReorderedListIsReadAsTheListItIs(callable $reorder, string $class): void
    {
        $this->http->addResponse(200, ['data' => [['id' => 'a', 'sort' => 1], ['id' => 'b', 'sort' => 2]]]);

        $stages = $reorder($this->client(), ['a', 'b']);

        self::assertInstanceOf(\Enlivy\Collection::class, $stages);
        self::assertContainsOnlyInstancesOf($class, $stages->getData());
        self::assertSame(['a', 'b'], array_map(static fn(object $stage): string => $stage->id, iterator_to_array($stages)));
        self::assertCount(2, $stages);
        self::assertSame('b', $stages[1]->id);
        self::assertSame([['id' => 'a', 'sort' => 1], ['id' => 'b', 'sort' => 2]], $stages->toArray());
        self::assertSame(200, $stages->lastResponse()?->statusCode);
    }

    /** @return iterable<string, array{callable, class-string}> */
    public static function reorders(): iterable
    {
        yield 'contract statuses' => [static fn(EnlivyClient $c, array $ids) => $c->contractStatuses->reorder(['organization_contract_status_ids' => $ids]), \Enlivy\Organization\ContractStatus::class];
        yield 'prospect stages' => [static fn(EnlivyClient $c, array $ids) => $c->prospectStages->reorder(['organization_prospect_stage_ids' => $ids]), \Enlivy\Organization\ProspectStage::class];
        yield 'task stages' => [static fn(EnlivyClient $c, array $ids) => $c->taskStages->reorder(['organization_task_stage_ids' => $ids]), \Enlivy\Organization\TaskStage::class];
    }
}
