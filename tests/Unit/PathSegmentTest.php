<?php

declare(strict_types=1);

namespace Enlivy\Tests\Unit;

use Enlivy\EnlivyClient;
use Enlivy\EnlivyClientInterface;
use Enlivy\EnlivyPortalClient;
use Enlivy\Exception\InvalidArgumentException;
use Enlivy\Service\ClientPortal\PortalServiceFactory;
use Enlivy\Service\CoreServiceFactory;
use Enlivy\Tests\Mock\MockHttpClient;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PathSegmentTest extends TestCase
{
    /** @return iterable<string, array{class-string<EnlivyClientInterface>, string, string, int}> */
    public static function valuesWrittenIntoAPath(): iterable
    {
        foreach ([EnlivyClient::class => CoreServiceFactory::class, EnlivyPortalClient::class => PortalServiceFactory::class] as $client => $factory) {
            $services = (new \ReflectionMethod($factory, 'getServiceMap'))->invoke(new $factory(self::client($client, new MockHttpClient())));

            foreach ($services as $accessor => $service) {
                foreach ((new \ReflectionClass($service))->getMethods(\ReflectionMethod::IS_PUBLIC) as $method) {
                    if (str_starts_with($method->getName(), '__')) {
                        continue;
                    }

                    foreach ($method->getParameters() as $position => $parameter) {
                        if ((string) $parameter->getType() === 'string') {
                            yield "{$client} {$accessor}->{$method->getName()}(\${$parameter->getName()})" => [$client, $accessor, $method->getName(), $position];
                        }
                    }
                }
            }
        }
    }

    /** @param class-string<EnlivyClientInterface> $client */
    #[DataProvider('valuesWrittenIntoAPath')]
    public function testNoValueOfAnyMethodChangesWhichPathIsCalled(string $client, string $accessor, string $method, int $position): void
    {
        $http = new MockHttpClient();
        $service = self::client($client, $http)->{$accessor};
        $parameters = (new \ReflectionMethod($service, $method))->getParameters();
        $arguments = array_map(static fn(\ReflectionParameter $parameter): mixed => match (true) {
            $parameter->isOptional() => $parameter->getDefaultValue(),
            (string) $parameter->getType() === 'string' => 'id_1',
            default => [],
        }, $parameters);

        if ($accessor === 'discovery' && in_array($method, ['resource', 'portalResource'], true)) {
            $service->{$method}('../users');
            self::assertSame('../users', $http->getLastRequest()['params']['resource']);

            return;
        }

        foreach (['', '../users', 'id_1/tag/id_2'] as $value) {
            $arguments[$position] = $value;

            try {
                $service->{$method}(...$arguments);
                self::fail("\"{$value}\" was sent to " . $http->getLastRequest()['url']);
            } catch (InvalidArgumentException) {
                self::assertSame(0, $http->getRequestCount());
            }
        }
    }

    #[DataProvider('valuesThatAreNoSegment')]
    public function testAValueThatIsNoPathSegmentIsRefusedBeforeAnyRequest(string $id): void
    {
        $http = new MockHttpClient();

        try {
            self::client(EnlivyClient::class, $http)->invoices->delete($id);
            self::fail('It was sent to ' . $http->getLastRequest()['url']);
        } catch (InvalidArgumentException) {
            self::assertSame(0, $http->getRequestCount());
        }
    }

    /** @return iterable<string, array{string}> */
    public static function valuesThatAreNoSegment(): iterable
    {
        yield 'empty' => [''];
        yield 'the same directory' => ['.'];
        yield 'the parent directory' => ['..'];
        yield 'another organization' => ['../../org_b/invoices/org_inv_9'];
        yield 'a query' => ['org_inv_1?include=x'];
        yield 'a fragment' => ['org_inv_1#x'];
        yield 'a backslash' => ['..\\users'];
        yield 'a space' => ['org_inv_1 x'];
        yield 'a line break' => ["org_inv_1\r\nX: y"];
        yield 'a line feed at the end' => ["org_inv_1\n"];
        yield 'a null byte' => ["org_inv_1\0"];
        yield 'a delete character' => ["org_inv_1\x7F"];
        yield 'an encoded delete character' => ['org_inv_1%7F'];
        yield 'an encoded slash' => ['org_inv_1%2Ftag'];
        yield 'an encoded backslash' => ['org_inv_1%5Ctag'];
        yield 'an encoded question mark' => ['org_inv_1%3Fx'];
        yield 'an encoded number sign' => ['org_inv_1%23x'];
        yield 'a slash encoded twice' => ['a%252Fb'];
        yield 'a percent sign before one digit' => ['50%2'];
        yield 'a percent sign before letters' => ['50%OFF'];
        yield 'encoded dots' => ['%2e%2E'];
        yield 'a line break encoded' => ['a%0d%0ab'];
        yield 'dots encoded twice' => ['%252e%252e'];
        yield 'a lone percent sign' => ['50%'];
    }

    public function testAnOrganizationIdIsHeldToTheSameRule(): void
    {
        $http = new MockHttpClient();
        $client = self::client(EnlivyClient::class, $http);

        foreach (['', 'org_a/invoices/x?y='] as $organizationId) {
            foreach ([
                static fn() => $client->invoices->list(['organization_id' => $organizationId]),
                static fn() => $client->settings->retrieveForUser('user_1', 'key', ['organization_id' => $organizationId]),
            ] as $call) {
                try {
                    $call();
                    self::fail('It was sent to ' . $http->getLastRequest()['url']);
                } catch (InvalidArgumentException) {
                    self::assertSame(0, $http->getRequestCount());
                }
            }
        }
    }

    public function testWhatARecordIsNamedByStillReachesItsPath(): void
    {
        $http = new MockHttpClient();
        $client = self::client(EnlivyClient::class, $http);

        foreach (['org_inv_2ZkTn8RbYcW4sJdHaMpE', '48213', '018f2b3c-6d1e-7a55-9c1e-3f1f2f6d7e8a', 'WELCOME%202026', 'a.b~c:d@e+f'] as $id) {
            $client->invoices->retrieve($id);
            self::assertStringEndsWith("/organizations/org_default/invoices/{$id}", $http->getLastRequest()['url']);
        }
    }

    public function testACodeWithOtherCharactersReachesItsPath(): void
    {
        $http = new MockHttpClient();
        $client = self::client(EnlivyClient::class, $http);

        foreach ([
            "SPRING!$&'()*,;=" => "SPRING!$&'()*,;=",
            'a[1]|"b"<c>^`{d}' => 'a%5B1%5D%7C%22b%22%3Cc%3E%5E%60%7Bd%7D',
            'Ștefan' => '%C8%98tefan',
            "\xff" => '%FF',
            '50%25OFF' => '50%25OFF',
            '...' => '...',
        ] as $code => $sent) {
            $client->invitationCodes->retrieve($code);
            self::assertStringEndsWith("/invitation-codes/{$sent}", $http->getLastRequest()['url']);
        }
    }

    public function testAPortalsOrganizationIdIsHeldToTheSameRule(): void
    {
        $http = new MockHttpClient();

        $this->expectException(InvalidArgumentException::class);

        self::client(EnlivyPortalClient::class, $http)->invoices->list(['organization_id' => 'org_a/../org_b']);
    }

    /** @param class-string<EnlivyClientInterface> $client */
    private static function client(string $client, MockHttpClient $http): EnlivyClientInterface
    {
        $credential = $client === EnlivyPortalClient::class ? ['portal_token' => 'portal_tok'] : ['api_key' => '1|test_token'];

        return new $client($credential + ['organization_id' => 'org_default', 'http_client' => $http]);
    }
}
