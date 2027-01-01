<?php

declare(strict_types=1);

namespace Enlivy\Tests\Unit;

use Enlivy\ApiResource;
use Enlivy\EnlivyClient;
use Enlivy\EnlivyObject;
use Enlivy\EnlivyPortalClient;
use Enlivy\Tests\Mock\MockHttpClient;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class DeleteAndRestoreTest extends TestCase
{
    private const string RECORDED = 'deletes-and-restores.json';

    /** @var array<string, string>|null */
    private static ?array $answers = null;

    /**
     * Most answer `{"status": "ok"}` and no record. What each one answers is recorded from the API in
     * `tests/Fixtures/deletes-and-restores.json`, so a method added later states it there too.
     */
    #[DataProvider('methods')]
    public function testItIsTypedAsWhatTheApiAnswers(string $client, string $service, string $method): void
    {
        $http = new MockHttpClient();
        $sdk = self::sdk($client, $http);
        $reflection = new \ReflectionMethod($sdk->{$service}, $method);
        $call = static fn(): mixed => $reflection->invokeArgs($sdk->{$service}, array_map(
            static fn(\ReflectionParameter $param): mixed => match (true) {
                $param->isDefaultValueAvailable() => $param->getDefaultValue(),
                (string) $param->getType() === 'array' => [],
                default => 'ID',
            },
            $reflection->getParameters(),
        ));

        $http->addResponse(200, ['data' => ['id' => 'id_1']]);
        $call();
        $address = "{$http->getLastRequest()['method']} " . str_replace('ID', '{}', substr($http->getLastRequest()['url'], strlen('https://api.enlivy.com')));
        $answer = self::answers()[$address] ?? self::fail("{$address} is not recorded in tests/Fixtures/" . self::RECORDED);

        $documented = preg_match("/@method (\\w+) {$method}\\(/", (string) (new \ReflectionClass($sdk->{$service}))->getDocComment(), $match) === 1 ? $match[1] : null;
        $declared = substr((string) strrchr((string) $reflection->getReturnType(), '\\'), 1);

        if ($answer === 'status') {
            $http->addResponse(200, ['status' => 'ok']);
            $answered = $call();

            self::assertSame(['EnlivyObject', null], [$declared, $documented]);
            self::assertSame([EnlivyObject::class, 'ok'], [$answered::class, $answered->status]);

            return;
        }

        $http->addResponse(200, ['data' => ['id' => 'id_1']]);
        $answered = $call();

        self::assertInstanceOf(ApiResource::class, $answered);
        self::assertSame(substr((string) strrchr($answered::class, '\\'), 1), $documented ?? $declared);
        self::assertSame('id_1', $answered->id);
    }

    public function testEveryRecordedAnswerIsOfAMethodThatIs(): void
    {
        self::assertCount(count(self::answers()), iterator_to_array(self::methods()));
    }

    /** @return iterable<string, array{string, string, string}> */
    public static function methods(): iterable
    {
        foreach ([EnlivyClient::class, EnlivyPortalClient::class] as $client) {
            $sdk = self::sdk($client, new MockHttpClient());
            preg_match_all('/@property(?:-read)? \S+ \$(\w+)/', (string) (new \ReflectionClass($client))->getDocComment(), $services);

            foreach ($services[1] as $service) {
                foreach ((new \ReflectionClass($sdk->{$service}))->getMethods(\ReflectionMethod::IS_PUBLIC) as $method) {
                    if (preg_match('/^(delete|restore)/', $method->getName()) === 1) {
                        yield substr((string) strrchr($client, '\\'), 1) . " {$service}->{$method->getName()}()" => [$client, $service, $method->getName()];
                    }
                }
            }
        }
    }

    /** @return array<string, string> */
    private static function answers(): array
    {
        return self::$answers ??= json_decode((string) file_get_contents(dirname(__DIR__) . '/Fixtures/' . self::RECORDED), true, flags: JSON_THROW_ON_ERROR);
    }

    private static function sdk(string $client, MockHttpClient $http): EnlivyClient|EnlivyPortalClient
    {
        return new $client(['organization_id' => 'ID', 'http_client' => $http] + ($client === EnlivyClient::class ? ['api_key' => '1|a'] : ['portal_token' => 'a']));
    }
}
