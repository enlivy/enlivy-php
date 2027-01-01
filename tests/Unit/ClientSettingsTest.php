<?php

declare(strict_types=1);

namespace Enlivy\Tests\Unit;

use Enlivy\BaseEnlivyClient;
use Enlivy\Enlivy;
use Enlivy\EnlivyClient;
use Enlivy\EnlivyPortalClient;
use Enlivy\Exception\InvalidArgumentException;
use Enlivy\Tests\Mock\MockHttpClient;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ClientSettingsTest extends TestCase
{
    protected function tearDown(): void
    {
        Enlivy::reset();
    }

    /**
     * @param class-string $client
     * @param array<int|string, mixed> $config
     */
    #[DataProvider('unknownSettings')]
    public function testASettingAClientDoesNotHaveIsRefusedByName(string $client, array $config, string $message): void
    {
        Enlivy::configure(['api_key' => '1|a', 'portal_token' => 'a']);

        try {
            new $client($config);
            self::fail('The setting was ignored.');
        } catch (InvalidArgumentException $e) {
            self::assertStringStartsWith($message, $e->getMessage());
            self::assertStringNotContainsString('a-secret', $e->getMessage() . $e->getTraceAsString());
        }
    }

    /** @return iterable<string, array{class-string, array<int|string, mixed>, string}> */
    public static function unknownSettings(): iterable
    {
        $known = ' The settings are: ';

        yield 'the name of the global setting' => [EnlivyClient::class, ['max_network_retries' => 5], 'Unknown setting: "max_network_retries". It is a setting of Enlivy::configure().' . $known];
        yield 'a global setting no client has' => [EnlivyPortalClient::class, ['verify_ssl_certs' => false], 'Unknown setting: "verify_ssl_certs". It is a setting of Enlivy::configure().' . $known];
        yield 'a misspelled credential' => [EnlivyClient::class, ['acess_token' => 'a-secret'], 'Unknown setting: "acess_token". The nearest one is "access_token".' . $known];
        yield 'another letter case' => [EnlivyClient::class, ['apiKey' => 'a-secret'], 'Unknown setting: "apiKey". The nearest one is "api_key".' . $known];
        yield 'a null one' => [EnlivyClient::class, ['organisation_id' => null], 'Unknown setting: "organisation_id". The nearest one is "organization_id".' . $known];
        yield 'an unnamed one' => [EnlivyClient::class, ['a-secret'], 'Unknown setting: "0".' . $known];
        yield 'one like no other' => [EnlivyClient::class, ['webhook_secret' => 'a-secret'], 'Unknown setting: "webhook_secret".' . $known];
        yield 'one of the other client' => [EnlivyPortalClient::class, ['access_token' => 'a-secret'], 'Unknown setting: "access_token". It is a setting of EnlivyClient.' . $known];
        yield 'one of the portal client' => [EnlivyClient::class, ['portal_token' => 'a-secret'], 'Unknown setting: "portal_token". It is a setting of EnlivyPortalClient.' . $known];
        yield 'the class under the client' => [BaseEnlivyClient::class, ['time_out' => 1], 'Unknown setting: "time_out". The nearest one is "timeout".' . $known];
    }

    public function testTheRefusalListsWhatTheClientTakes(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('The settings are: portal_token, organization_id, api_base, http_client, max_retries, timeout, api_version, max_retry_after.');

        new EnlivyPortalClient(['portal_token' => 'a', 'api_key' => 'b']);
    }

    /** @param array<int|string, mixed> $config */
    #[DataProvider('unknownGlobalSettings')]
    public function testAGlobalSettingThatDoesNotExistIsRefusedAndNothingIsSet(array $config, string $message): void
    {
        try {
            Enlivy::configure(['api_key' => '1|a'] + $config);
            self::fail('The setting was ignored.');
        } catch (InvalidArgumentException $e) {
            self::assertStringStartsWith($message, $e->getMessage());
            self::assertStringNotContainsString('a-secret', $e->getMessage() . $e->getTraceAsString());
            self::assertNull(Enlivy::getApiKey());
        }
    }

    /** @return iterable<string, array{array<int|string, mixed>, string}> */
    public static function unknownGlobalSettings(): iterable
    {
        yield 'the name of a client setting' => [['max_retries' => 5], 'Unknown setting: "max_retries". It is a setting of EnlivyClient.'];
        yield 'a misspelled one' => [['organisation_id' => 'org_1'], 'Unknown setting: "organisation_id". The nearest one is "organization_id".'];
        yield 'a key of the application' => [['webhook_secret' => 'a-secret'], 'Unknown setting: "webhook_secret". The settings are: api_key, '];
    }

    public function testEveryStatedGlobalSettingIsTaken(): void
    {
        preg_match_all('/^\s+\*\s{5}(\w+)\?: /m', (string) (new \ReflectionMethod(Enlivy::class, 'configure'))->getDocComment(), $stated);

        self::assertCount(15, $stated[1]);
        Enlivy::configure(array_fill_keys($stated[1], null));
    }

    /** The settings a client states in its docblock are the ones it takes. */
    #[DataProvider('clients')]
    public function testEveryStatedSettingIsTaken(string $client, string $statedBy): void
    {
        preg_match_all('/^\s+\*\s{5}(\w+)\?: /m', (string) (new \ReflectionMethod($statedBy, '__construct'))->getDocComment(), $stated);
        $values = [
            'organization_id' => 'org_1', 'api_base' => 'https://api.enlivy.com', 'http_client' => new MockHttpClient(), 'max_retries' => 1,
            'timeout' => 1, 'on_token_refresh' => static fn(): null => null, 'api_version' => '2026-12-30', 'max_retry_after' => 1,
        ];

        self::assertGreaterThan(7, count($stated[1]));
        self::assertSame('org_1', (new $client(array_intersect_key($values, array_flip($stated[1])) + array_fill_keys($stated[1], 'a')))->getOrganizationId());
    }

    /** @return iterable<string, array{class-string, class-string}> */
    public static function clients(): iterable
    {
        yield 'core' => [EnlivyClient::class, BaseEnlivyClient::class];
        yield 'portal' => [EnlivyPortalClient::class, EnlivyPortalClient::class];
    }
}
