<?php

declare(strict_types=1);

namespace Enlivy\Tests\Unit;

use Enlivy\Collection;
use Enlivy\EnlivyClient;
use Enlivy\EnlivyObject;
use Enlivy\EnlivyPortalClient;
use Enlivy\Tests\Mock\MockHttpClient;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class AnswerTypeTest extends TestCase
{
    /**
     * Methods that declare an `EnlivyObject` because every service shares them, or because they always did, and are
     * answered with the record. Any other answers something of its own, so it must not come as the service's record.
     */
    private const array ANSWER_A_RECORD = [
        'addTag', 'removeTag', 'restore', 'createForUser', 'attachContract', 'charge', 'confirmPayment',
    ];

    #[DataProvider('objects')]
    public function testAnAnswerOfItsOwnIsNotReadAsTheServicesRecord(string $client, string $service, string $method): void
    {
        self::assertSame(EnlivyObject::class, self::answer($client, $service, $method, ['data' => ['id' => 'id_1']])::class);
    }

    #[DataProvider('lists')]
    public function testAListStatesTheItemsItAnswers(string $client, string $service, string $method): void
    {
        $reflection = new \ReflectionMethod(self::sdk($client)->{$service}, $method);
        $documented = preg_match('/@return \\w+<(\\w+)>/', (string) $reflection->getDocComment(), $item) === 1 ? $item[1] : null;

        if ($documented === 'T') {
            preg_match('/@use HasReorder<(\\w+)[,>]/', (string) file_get_contents((string) (new \ReflectionClass(self::sdk($client)->{$service}))->getFileName()), $item);
            $documented = $item[1] ?? null;
        }

        $answered = self::answer($client, $service, $method, ['data' => [['id' => 'id_1']]]);

        self::assertInstanceOf(Collection::class, $answered);
        self::assertSame((new \ReflectionClass($answered->getData()[0]))->getShortName(), $documented);
    }

    public function testADeliveryAndAnExchangeAreTheirOwnRecords(): void
    {
        $answer = ['data' => ['id' => 'id_1']];

        self::assertInstanceOf(\Enlivy\Organization\EventDelivery::class, self::answer(EnlivyClient::class, 'eventDestinations', 'test', $answer));
        self::assertInstanceOf(\Enlivy\Organization\InvoiceNetworkExchange::class, self::answer(EnlivyClient::class, 'invoices', 'peppolPush', $answer));
        self::assertInstanceOf(\Enlivy\User::class, self::answer(EnlivyClient::class, 'invitationCodes', 'referrals', ['data' => [['id' => 'usr_1']]])->getData()[0]);
    }

    /** @return iterable<string, array{class-string, string, string}> */
    public static function objects(): iterable
    {
        foreach (self::methods() as $name => [$client, $service, $method]) {
            if ((string) $method->getReturnType() === EnlivyObject::class && !in_array($method->getName(), self::ANSWER_A_RECORD, true)) {
                yield $name => [$client, $service, $method->getName()];
            }
        }
    }

    /** @return iterable<string, array{class-string, string, string}> */
    public static function lists(): iterable
    {
        foreach (self::methods() as $name => [$client, $service, $method]) {
            if (is_a((string) $method->getReturnType(), Collection::class, true)) {
                yield $name => [$client, $service, $method->getName()];
            }
        }
    }

    /** @return iterable<string, array{class-string, string, \ReflectionMethod}> */
    private static function methods(): iterable
    {
        foreach ([EnlivyClient::class, EnlivyPortalClient::class] as $client) {
            $sdk = self::sdk($client);
            preg_match_all('/@property(?:-read)? \\S+ \\$(\\w+)/', (string) (new \ReflectionClass($client))->getDocComment(), $services);

            foreach ($services[1] as $service) {
                foreach ((new \ReflectionClass($sdk->{$service}))->getMethods(\ReflectionMethod::IS_PUBLIC) as $method) {
                    yield substr((string) strrchr($client, '\\'), 1) . " {$service}->{$method->getName()}()" => [$client, $service, $method];
                }
            }
        }
    }

    /** @param array<string, mixed> $answer */
    private static function answer(string $client, string $service, string $method, array $answer): mixed
    {
        $sdk = self::sdk($client, (new MockHttpClient())->addResponse(200, $answer));
        $required = array_filter((new \ReflectionMethod($sdk->{$service}, $method))->getParameters(), static fn(\ReflectionParameter $param): bool => !$param->isOptional());

        return $sdk->{$service}->{$method}(...array_map(static fn(\ReflectionParameter $param): mixed => match ((string) $param->getType()) {
            'array' => ['a' => 'b'],
            'int' => 1,
            'bool' => true,
            default => 'id_1',
        }, $required));
    }

    private static function sdk(string $client, MockHttpClient $http = new MockHttpClient()): EnlivyClient|EnlivyPortalClient
    {
        return new $client(['organization_id' => 'org_1', 'http_client' => $http] + ($client === EnlivyClient::class ? ['api_key' => '1|a'] : ['portal_token' => 'a']));
    }
}
