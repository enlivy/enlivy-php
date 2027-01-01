<?php

declare(strict_types=1);

namespace Enlivy\Tests\Unit;

use Enlivy\Enlivy;
use Enlivy\EnlivyClient;
use Enlivy\Tests\Mock\MockHttpClient;
use PHPUnit\Framework\TestCase;

final class GlobalSettingsTest extends TestCase
{
    protected function tearDown(): void
    {
        Enlivy::reset();
    }

    public function testACertificateIsVerifiedUnlessItIsSwitchedOff(): void
    {
        self::assertTrue((new \ReflectionClass(Enlivy::class))->getDefaultProperties()['verifySslCerts']);

        Enlivy::setVerifySslCerts(false);
        self::assertFalse(Enlivy::getVerifySslCerts());

        Enlivy::reset();
        self::assertTrue(Enlivy::getVerifySslCerts());
    }

    public function testTheRuntimeIsStatedUntilItIsSwitchedOff(): void
    {
        $http = (new MockHttpClient())->addResponse(200, ['data' => ['id' => 'org_inv_1']])->addResponse(200, ['data' => ['id' => 'org_inv_1']]);
        $client = new EnlivyClient(['api_key' => '1|test_token', 'organization_id' => 'org_1', 'http_client' => $http]);

        $client->invoices->retrieve('org_inv_1');
        self::assertArrayHasKey('X-Enlivy-Client-User-Agent', $http->getLastRequest()['headers']);

        Enlivy::setEnableTelemetry(false);
        $client->invoices->retrieve('org_inv_1');
        self::assertArrayNotHasKey('X-Enlivy-Client-User-Agent', $http->getLastRequest()['headers']);
    }
}
