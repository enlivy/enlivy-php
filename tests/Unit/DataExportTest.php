<?php

declare(strict_types=1);

namespace Enlivy\Tests\Unit;

use Enlivy\EnlivyClient;
use Enlivy\Organization\DataExport;
use Enlivy\Tests\Mock\MockHttpClient;
use PHPUnit\Framework\TestCase;

final class DataExportTest extends TestCase
{
    private MockHttpClient $httpClient;
    private EnlivyClient $client;

    protected function setUp(): void
    {
        $this->httpClient = new MockHttpClient();
        $this->client = new EnlivyClient([
            'api_key' => '1|test_token',
            'organization_id' => 'org_default',
            'http_client' => $this->httpClient,
        ]);
    }

    public function testAnExportIsAskedForAndReadOnItsOwnPath(): void
    {
        $this->httpClient->addResponse(201, ['data' => ['id' => 'org_data_exp_1', 'type' => 'full', 'progress' => ['step' => 'waiting', 'percent' => 0]]]);

        $dataExport = $this->client->dataExports->create(['type' => 'full']);

        $this->assertInstanceOf(DataExport::class, $dataExport);
        $this->assertSame('waiting', $dataExport->progress['step']);
        $this->assertStringEndsWith('/organizations/org_default/data-exports', $this->httpClient->getLastRequest()['url']);
    }

    public function testADownloadAnswersTheLinkAndWhenItExpires(): void
    {
        $this->httpClient->addResponse(200, ['data' => ['url' => 'https://files.example.com/export.zip', 'expires_at' => '2026-12-20T13:00:00+00:00']]);

        $link = $this->client->dataExports->download('org_data_exp_1');

        $this->assertSame('https://files.example.com/export.zip', $link->url);
        $this->assertSame('2026-12-20T13:00:00+00:00', $link->expires_at);
        $this->assertStringEndsWith('/data-exports/org_data_exp_1/download', $this->httpClient->getLastRequest()['url']);
    }
}
