<?php

declare(strict_types=1);

namespace Enlivy\Tests\Unit;

use Enlivy\Enlivy;
use Enlivy\EnlivyClient;
use Enlivy\Tests\Mock\MockHttpClient;
use Enlivy\Util\RequestOptions;
use PHPUnit\Framework\TestCase;

final class ApiVersionTest extends TestCase
{
    public function testTheVersionIsTheOneTheFieldsAndTheRecordsAreStatedFrom(): void
    {
        $contract = json_decode((string) file_get_contents(dirname(__DIR__) . '/Fixtures/contract.json'), true, flags: JSON_THROW_ON_ERROR);

        self::assertSame($contract['version'], Enlivy::API_VERSION);
    }

    public function testEveryRequestStatesTheVersionAndOneMayAskForAnother(): void
    {
        $httpClient = new MockHttpClient();
        $httpClient->addResponse(200, ['data' => ['id' => 'org_inv_1']])->addResponse(200, ['data' => ['id' => 'org_inv_1']]);
        $client = new EnlivyClient(['api_key' => '1|test_token', 'organization_id' => 'org_test', 'http_client' => $httpClient]);

        $client->invoices->retrieve('org_inv_1');
        $client->invoices->retrieve('org_inv_1', [], new RequestOptions(headers: ['Enlivy-Version' => '2030-01-01']));

        $stated = array_map(static fn (array $request): string => $request['headers']['Enlivy-Version'], $httpClient->getRequests());
        self::assertSame([Enlivy::API_VERSION, '2030-01-01'], $stated);
    }
}
