<?php

declare(strict_types=1);

namespace Enlivy\Tests\Unit;

use Enlivy\EnlivyClient;
use Enlivy\Exception\ApiConnectionException;
use Enlivy\Exception\NotFoundException;
use Enlivy\Exception\ServerException;
use Enlivy\Tests\Mock\MockHttpClient;
use Enlivy\Tests\Mock\UnreachableHttpClient;
use Enlivy\Util\RequestOptions;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class RetryTest extends TestCase
{
    private MockHttpClient $httpClient;

    protected function setUp(): void
    {
        $this->httpClient = new MockHttpClient();
    }

    private function makeClient(int $maxRetries = 1): EnlivyClient
    {
        return new EnlivyClient([
            'api_key' => '1|test_token',
            'organization_id' => 'org_test',
            'http_client' => $this->httpClient,
            'max_retries' => $maxRetries,
        ]);
    }

    public function testGetIsRetriedOnServerErrorThenSucceeds(): void
    {
        $this->httpClient
            ->addResponse(503, ['message' => 'Service unavailable'])
            ->addResponse(200, ['data' => ['id' => 'org_inv_1', 'object' => 'invoice']]);

        $invoice = $this->makeClient()->invoices->retrieve('org_inv_1');

        $this->assertSame('org_inv_1', $invoice->id);
        $this->assertSame(2, $this->httpClient->getRequestCount());
    }

    #[DataProvider('statusesOfAServerThatMayAnswerLater')]
    public function testAReadIsRetriedOnEachStatusThatMayPass(int $status): void
    {
        $this->httpClient->addResponse($status, ['message' => 'Later'])->addResponse(200, ['data' => ['id' => 'org_inv_1']]);

        $this->assertSame('org_inv_1', $this->makeClient()->invoices->retrieve('org_inv_1')->id);
        $this->assertSame(2, $this->httpClient->getRequestCount());
    }

    /** @return iterable<string, array{int}> */
    public static function statusesOfAServerThatMayAnswerLater(): iterable
    {
        foreach ([429, 500, 502, 503, 504] as $status) {
            yield (string) $status => [$status];
        }
    }

    public function testGetIsNotRetriedOnClientError(): void
    {
        $this->httpClient->addResponse(404, ['message' => 'Not found']);

        try {
            $this->makeClient()->invoices->retrieve('org_inv_missing');
            $this->fail('Expected NotFoundException');
        } catch (NotFoundException) {
        }

        $this->assertSame(1, $this->httpClient->getRequestCount());
    }

    public function testPostWithoutIdempotencyKeyIsNotRetried(): void
    {
        $this->httpClient->addResponse(503, ['message' => 'Service unavailable']);

        try {
            $this->makeClient()->invoices->create(['currency' => 'EUR']);
            $this->fail('Expected ServerException');
        } catch (ServerException) {
        }

        $this->assertSame(1, $this->httpClient->getRequestCount());
    }

    public function testPostWithIdempotencyKeyIsRetried(): void
    {
        $this->httpClient
            ->addResponse(503, ['message' => 'Service unavailable'])
            ->addResponse(201, ['data' => ['id' => 'org_inv_2', 'object' => 'invoice']]);

        $invoice = $this->makeClient()->invoices->create(
            ['currency' => 'EUR'],
            new RequestOptions(idempotencyKey: 'idem_123'),
        );

        $this->assertSame('org_inv_2', $invoice->id);
        $this->assertSame(2, $this->httpClient->getRequestCount());

        foreach ($this->httpClient->getRequests() as $request) {
            $this->assertSame('idem_123', $request['headers']['Idempotency-Key'] ?? null);
        }
    }

    /** @param callable(EnlivyClient): mixed $call */
    #[DataProvider('getsThatAct')]
    public function testAGetThatActsIsNotRepeated(callable $call): void
    {
        $http = new UnreachableHttpClient();

        try {
            $call(new EnlivyClient(['api_key' => '1|a', 'http_client' => $http, 'max_retries' => 2]));
            $this->fail('It answered.');
        } catch (ApiConnectionException) {
            $this->assertSame(1, $http->requestCount);
        }

        $this->httpClient->addResponse(503, [])->addResponse(200, ['status' => 'ok']);

        try {
            $call($this->makeClient());
            $this->fail('It was repeated.');
        } catch (ServerException) {
            $this->assertSame(1, $this->httpClient->getRequestCount());
        }
    }

    /** @return iterable<string, array{callable(EnlivyClient): mixed}> */
    public static function getsThatAct(): iterable
    {
        yield 'the summary email' => [static fn(EnlivyClient $client): mixed => $client->users->sendSummaryEmail('usr_1')];
        yield 'the sign-out' => [static fn(EnlivyClient $client): mixed => $client->authentication->logout()];
        yield 'the translation' => [static fn(EnlivyClient $client): mixed => $client->misc->translate(['organization_id' => 'org_1', 'text' => 'Salut'])];
        yield 'the fetch of received invoices' => [static fn(EnlivyClient $client): mixed => $client->invoiceNetworkExchanges->pull('ro_anaf', ['organization_id' => 'org_1'])];
    }

    public function testAGetThatReadsIsRepeatedAfterALostConnection(): void
    {
        $http = new UnreachableHttpClient();

        try {
            (new EnlivyClient(['api_key' => '1|a', 'http_client' => $http, 'max_retries' => 1]))->users->retrieve('usr_1');
            $this->fail('It answered.');
        } catch (ApiConnectionException) {
            $this->assertSame(2, $http->requestCount);
        }
    }

    public function testRetriesStopAfterMaxRetries(): void
    {
        $this->httpClient
            ->addResponse(503, ['message' => 'down'])
            ->addResponse(503, ['message' => 'down'])
            ->addResponse(503, ['message' => 'down']);

        try {
            $this->makeClient(maxRetries: 2)->invoices->retrieve('org_inv_1');
            $this->fail('Expected ServerException');
        } catch (ServerException) {
        }

        $this->assertSame(3, $this->httpClient->getRequestCount());
    }

    public function testRequestRawThrowsTypedExceptionOnHttpError(): void
    {
        $this->httpClient->addResponse(404, ['message' => 'Not found']);

        $this->expectException(NotFoundException::class);

        $this->makeClient()->invoices->download('org_inv_missing');
    }
}
