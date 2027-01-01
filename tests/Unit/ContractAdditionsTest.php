<?php

declare(strict_types=1);

namespace Enlivy\Tests\Unit;

use Enlivy\Collection;
use Enlivy\EnlivyClient;
use Enlivy\Exception\InvalidArgumentException;
use Enlivy\Tests\Mock\MockHttpClient;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ContractAdditionsTest extends TestCase
{
    private MockHttpClient $http;

    private EnlivyClient $client;

    protected function setUp(): void
    {
        $this->http = new MockHttpClient();
        $this->client = new EnlivyClient(['api_key' => '1|test_token', 'organization_id' => 'org_1', 'http_client' => $this->http]);
    }

    public function testInvoicesAndNetworkExchangesAreFilteredByKindAndDirection(): void
    {
        $this->client->invoices->list(['type' => ['credit_note', 'proforma']]);
        self::assertSame(['type' => ['credit_note', 'proforma']], $this->http->getLastRequest()['params']);

        $this->client->invoiceNetworkExchanges->list(['direction' => 'inbound']);
        self::assertSame(['direction' => 'inbound'], $this->http->getLastRequest()['params']);
    }

    public function testConsumerRatesAreReadOfOneTaxClass(): void
    {
        $this->client->taxClasses->retrieve('org_tax_class_1', ['include' => ['eu_consumer_rates']]);

        self::assertSame(['include' => 'eu_consumer_rates'], $this->http->getLastRequest()['params']);
    }

    /** @param callable(EnlivyClient, array<string, list<string>>): mixed $call */
    #[DataProvider('taxClassCallsWithoutConsumerRates')]
    public function testConsumerRatesAreRefusedWhereNoneAreAnswered(callable $call): void
    {
        $call($this->client, ['include' => ['tax_rates_overview']]);

        $this->expectException(InvalidArgumentException::class);
        $call($this->client, ['include' => ['eu_consumer_rates']]);
    }

    /** @return iterable<string, array{callable}> */
    public static function taxClassCallsWithoutConsumerRates(): iterable
    {
        yield 'list' => [static fn(EnlivyClient $c, array $p) => $c->taxClasses->list($p)];
        yield 'create' => [static fn(EnlivyClient $c, array $p) => $c->taxClasses->create($p)];
        yield 'update' => [static fn(EnlivyClient $c, array $p) => $c->taxClasses->update('org_tax_class_1', $p)];
        yield 'delete' => [static fn(EnlivyClient $c, array $p) => $c->taxClasses->delete('org_tax_class_1', $p)];
        yield 'retire' => [static fn(EnlivyClient $c, array $p) => $c->taxClasses->retire('org_tax_class_1', $p)];
        yield 'unretire' => [static fn(EnlivyClient $c, array $p) => $c->taxClasses->unretire('org_tax_class_1', $p)];
    }

    public function testUnpaidInvoiceTotalsAreOneRowPerCurrency(): void
    {
        $this->http->addResponse(200, ['data' => [
            ['currency' => 'EUR', 'receivable_open' => '1190.000000', 'receivable_open_count' => 2],
            ['currency' => 'RON', 'receivable_open' => '0.000000', 'receivable_open_count' => 0],
        ]]);

        $totals = $this->client->analytics->unpaidInvoiceTotals();

        self::assertInstanceOf(Collection::class, $totals);
        self::assertSame(['EUR', '1190.000000'], [$totals->first()->currency, $totals->first()->receivable_open]);
        self::assertStringEndsWith('/organizations/org_1/invoices/analytics/unpaid-totals', $this->http->getLastRequest()['url']);
    }

    public function testTheVersionsOfTheApiAreListed(): void
    {
        $this->http->addResponse(200, ['data' => ['newest' => '2026-12-30', 'versions' => [['version' => '2026-12-30', 'changes' => []]]]]);

        $catalog = $this->client->discovery->versions();

        self::assertSame('2026-12-30', $catalog->newest);
        self::assertStringEndsWith('/discovery/versions', $this->http->getLastRequest()['url']);
    }
}
