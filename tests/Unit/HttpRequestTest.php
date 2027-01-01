<?php

declare(strict_types=1);

namespace Enlivy\Tests\Unit;

use Enlivy\Enlivy;
use Enlivy\EnlivyClient;
use Enlivy\EnlivyClientInterface;
use Enlivy\EnlivyPortalClient;
use Enlivy\Exception\InvalidArgumentException;
use Enlivy\Exception\NotFoundException;
use Enlivy\HttpClient\HttpClientInterface;
use Enlivy\HttpClient\HttpRequest;
use Enlivy\Tests\Mock\MockHttpClient;
use Enlivy\Util\RequestOptions;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class HttpRequestTest extends TestCase
{
    private const array OAUTH = ['access_token' => 'eat_1', 'refresh_token' => 'ert_1', 'client_id' => 'oac_1', 'client_secret' => 'ocs_1'];

    private MockHttpClient $http;

    protected function setUp(): void
    {
        $this->http = new MockHttpClient();
    }

    public function testAClientHasOneMethod(): void
    {
        self::assertSame(['send'], get_class_methods(HttpClientInterface::class));
    }

    public function testARequestHoldsABodyOrAnUploadAndNeverChanges(): void
    {
        self::assertTrue((new \ReflectionClass(HttpRequest::class))->isReadOnly());
        self::assertTrue((new \ReflectionClass(HttpRequest::class))->isFinal());

        $this->expectException(InvalidArgumentException::class);
        new HttpRequest('POST', 'https://x', body: '', multipart: []);
    }

    public function testAHeaderIsSetInAnyLetterCaseAndTheRestIsKept(): void
    {
        foreach ([['body' => '{}'], ['multipart' => ['a' => 'b']]] as $content) {
            $request = new HttpRequest(...['method' => 'POST', 'url' => 'https://x/?a=1', 'headers' => ['X-A' => '1', 'accept' => 'a'], 'timeout' => 9] + $content);
            $changed = $request->withHeader('Accept', 'b');

            self::assertSame(['X-A' => '1', 'Accept' => 'b'], $changed->headers);
            self::assertSame(['X-A' => '1', 'accept' => 'a'], $request->headers);
            self::assertSame(array_diff_key(get_object_vars($request), ['headers' => 1]), array_diff_key(get_object_vars($changed), ['headers' => 1]));
        }
    }

    public function testADumpOfARequestShowsNoHeaderAndNoBody(): void
    {
        $dump = print_r([
            new HttpRequest('POST', 'https://x', ['Authorization' => 'TOPSECRET'], 'TOPSECRET'),
            new HttpRequest('POST', 'https://x', multipart: ['a' => 'TOPSECRET']),
        ], true);

        self::assertStringNotContainsString('TOPSECRET', $dump);
        self::assertStringContainsString('[Authorization] => (set)', $dump);
        self::assertStringContainsString('https://x', $dump);
    }

    public function testAHeaderReachesTheClientAsText(): void
    {
        $this->client()->tags->list([], new RequestOptions(headers: ['X-N' => 5, 'X-B' => true, 'X-F' => false, 'X-O' => 0, 'X-Z' => null, 'Accept-Language' => null], locale: 'ro'));
        $headers = $this->last()->headers;

        self::assertSame(['5', '1', '', '0'], [$headers['X-N'], $headers['X-B'], $headers['X-F'], $headers['X-O']]);
        self::assertArrayNotHasKey('X-Z', $headers);
        self::assertArrayNotHasKey('Accept-Language', $headers);

        $this->expectException(InvalidArgumentException::class);
        $this->client()->tags->list([], new RequestOptions(headers: ['Idempotency-Key' => null]));
    }

    public function testAListIsNoHeaderValue(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('The value of the X-A header is a list. Give it as one text.');
        $this->client()->tags->list([], new RequestOptions(headers: ['X-A' => ['a', 'b']]));
    }

    public function testAHeaderSetByAClientCannotStartAnother(): void
    {
        $refused = 0;

        foreach ([['X-A', "a\r\nX-B: b"], ['X-A', "a\0"], ["X-A: a\r\nX-B", 'b'], ['', 'a']] as [$name, $value]) {
            try {
                (new HttpRequest('GET', 'https://x'))->withHeader($name, $value);
            } catch (InvalidArgumentException) {
                $refused++;
            }
        }

        self::assertSame(4, $refused);
    }

    /** @param class-string<EnlivyClient|EnlivyPortalClient> $client */
    #[DataProvider('clients')]
    public function testAnOperationTheSdkDoesNotCoverIsCalledAsEveryOther(string $client, string $credential, string $header, string $sent): void
    {
        $sdk = new $client([$credential => '1|a', 'api_base' => 'https://api.test/base', 'http_client' => $this->http]);
        $this->http->addResponse(503, [])->addResponse(200, ['data' => ['id' => 'x']])->addResponse(200, [])->addResponse(404, ['message' => 'None.']);

        $answer = $sdk->rawRequest('get', '/new/things?a=1', ['b' => 2, 'include' => 'c,d']);
        self::assertSame(['data' => ['id' => 'x']], $answer->json);
        self::assertSame(['GET', 'https://api.test/base/new/things?a=1&b=2&include=c%2Cd'], [$this->last()->method, $this->last()->url]);
        self::assertSame([$sent, Enlivy::API_VERSION], [$this->last()->headers[$header], $this->last()->headers['Enlivy-Version']]);
        self::assertSame(2, $this->http->getRequestCount());

        $sdk->rawRequest('POST', '/new/things', ['a' => ['b' => 1]], new RequestOptions(timeout: 7));
        self::assertSame(['{"a":{"b":1}}', 7], [$this->last()->body, $this->last()->timeout]);

        $this->expectException(NotFoundException::class);
        $sdk->rawRequest('DELETE', '/new/things/1');
    }

    public function testAWriteWithNoParametersSendsWhatAServiceSends(): void
    {
        $client = $this->client();
        $client->tags->create([]);
        $service = $this->last();
        $client->rawRequest('POST', '/organizations/org_1/tags');

        self::assertTrue((new \ReflectionClass(EnlivyClientInterface::class))->hasMethod('rawRequest'));
        self::assertSame('[]', $service->body);
        self::assertEquals($service, $this->last());
    }

    public function testAPathThatLeadsToAnotherIsNeverSent(): void
    {
        $refused = 0;

        foreach (['/a/../b', '/a/..', '/..', '/./a', '/a/%2e%2E/b', '/a/.%2e?x=1', '/%2E', '/a/%2e/'] as $path) {
            try {
                $this->client()->rawRequest('DELETE', $path);
            } catch (InvalidArgumentException) {
                $refused++;
            }
        }

        self::assertSame([8, 0], [$refused, $this->http->getRequestCount()]);

        foreach (['/a..b/...', '/a?path=/../b'] as $path) {
            $this->client()->rawRequest('GET', $path);
            self::assertStringEndsWith($path, $this->last()->url);
        }
    }

    /** @return iterable<string, array{class-string, string, string, string}> */
    public static function clients(): iterable
    {
        yield 'the client' => [EnlivyClient::class, 'api_key', 'Authorization', 'Bearer 1|a'];
        yield 'the portal client' => [EnlivyPortalClient::class, 'portal_token', 'x-enlivy-client-api-key', '1|a'];
    }

    public function testAPathThatCouldNameAnotherHostIsNeverSent(): void
    {
        $refused = 0;

        foreach (['', 'x', '@evil.test/x', '.evil.test/x', ':8080/x', 'https://evil.test/x', '//evil.test/x', '/x#a', '/x\\a', '/x a', "/x\r\nHost: evil.test", "/x\n"] as $path) {
            foreach ([['GET', $path], ["GET / HTTP/1.1\r\nHost: evil.test\r\n\r\nGET", '/x'], ["GET\n", '/x']] as [$method, $to]) {
                try {
                    $this->client()->rawRequest($method, $to);
                } catch (InvalidArgumentException) {
                    $refused++;
                }
            }
        }

        self::assertSame([36, 0], [$refused, $this->http->getRequestCount()]);
    }

    public function testAWriteIsFinishedAsJson(): void
    {
        $this->client()->tags->create(['name' => 'a/ă', 'include' => ['organization'], 'none' => null], new RequestOptions(timeout: 7));
        $request = $this->last();

        self::assertSame(['POST', '{"name":"a\/\u0103","none":null}', null, 7], [$request->method, $request->body, $request->multipart, $request->timeout]);
        self::assertStringEndsWith('/tags?include=organization', $request->url);
        self::assertSame('application/json', $request->headers['Content-Type']);
    }

    public function testARequestWaitsAsLongAsItsClientSays(): void
    {
        $this->client(['api_key' => '1|a', 'timeout' => 9])->tags->list();

        self::assertSame(9, $this->last()->timeout);
    }

    public function testAReadAndADeleteCarryTheirParamsInTheAddress(): void
    {
        foreach (['GET', 'delete'] as $method) {
            $this->client()->getRequestor()->request($method, '/x?a=1', ['b' => [true, 2]]);
            $request = $this->last();

            self::assertSame([strtoupper($method), null, null], [$request->method, $request->body, $request->multipart]);
            self::assertStringEndsWith('/x?a=1&b%5B0%5D=1&b%5B1%5D=2', $request->url);
            self::assertArrayNotHasKey('Content-Type', $request->headers);
        }
    }

    public function testAnUploadIsFinishedAsFieldsAndItsFileIsNotRead(): void
    {
        $file = new \CURLFile('/nowhere/a.pdf');
        $this->client()->files->create(['file' => $file, 'tags' => ['x' => ['b' => true]], 'none' => null, 'include' => 'tag_ids'], new RequestOptions(headers: ['content-type' => 'application/json']));
        $request = $this->last();

        self::assertSame([null, ['file' => $file, 'tags[x][b]' => '1', 'none' => '']], [$request->body, $request->multipart]);
        self::assertStringEndsWith('?include=tag_ids', $request->url);
        self::assertSame([], array_filter(array_keys($request->headers), static fn(string $name): bool => strcasecmp($name, 'Content-Type') === 0));
    }

    public function testACallSentAgainSendsWhatWasReadOnce(): void
    {
        $read = 0;
        $rows = (static function () use (&$read): \Generator {
            $read++;
            yield ['a' => 1];
        })();
        $this->http->addResponse(503, [])->addResponse(401, [])->addResponse(200, ['access_token' => 'eat_2'])->addResponse(200, ['data' => ['id' => 'x']]);

        $this->client(self::OAUTH)->invoices->create(['line_items' => $rows], new RequestOptions(idempotencyKey: 'k', headers: ['X-Note' => 'n']));

        $sent = array_column($this->http->getRequests(), 'request');
        self::assertSame(1, $read);
        self::assertSame(array_fill(0, 3, '{"line_items":[{"a":1}]}'), [$sent[0]->body, $sent[1]->body, $sent[3]->body]);
        self::assertSame(['{"grant_type":"refresh_token","refresh_token":"ert_1","client_id":"oac_1","client_secret":"ocs_1"}', 30], [$sent[2]->body, $sent[2]->timeout]);
        self::assertSame(['k', 'n', 'Bearer eat_2'], [$sent[3]->headers['Idempotency-Key'], $sent[3]->headers['X-Note'], $sent[3]->headers['Authorization']]);
    }

    public function testADownloadIsSentAsEveryCallAndItsFailureIsReadFromTheAnswer(): void
    {
        $this->http->addRawResponse(200, '%PDF');
        self::assertSame('%PDF', $this->client()->invoices->download('org_inv_1')->contents);
        self::assertSame('GET', $this->last()->method);

        $this->http->addResponse(404, ['error' => ['code' => 'not_found']]);
        $this->expectException(NotFoundException::class);
        $this->client()->invoices->download('org_inv_1');
    }

    private function last(): HttpRequest
    {
        return $this->http->getLastRequest()['request'];
    }

    /** @param array<string, mixed> $config */
    private function client(array $config = ['api_key' => '1|a']): EnlivyClient
    {
        return new EnlivyClient($config + ['organization_id' => 'org_1', 'http_client' => $this->http]);
    }
}
