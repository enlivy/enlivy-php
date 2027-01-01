<?php

declare(strict_types=1);

namespace Enlivy\Tests\Unit;

use Enlivy\EnlivyClient;
use Enlivy\Enums\Organization\EntityManifest;
use Enlivy\Exception\InvalidArgumentException;
use Enlivy\Tests\Mock\MockHttpClient;
use PHPUnit\Framework\TestCase;

final class HasIncludesTest extends TestCase
{
    private MockHttpClient $httpClient;
    private EnlivyClient $client;

    protected function setUp(): void
    {
        $this->httpClient = new MockHttpClient();
        $this->client = new EnlivyClient([
            'api_key' => '1|test_token',
            'organization_id' => 'org_test',
            'http_client' => $this->httpClient,
        ]);
    }

    public function testValidIncludesAsArrayPass(): void
    {
        $this->httpClient->addResponse(200, ['data' => []]);

        $this->client->prospects->list([
            'include' => ['organization', 'organization_prospect_stage'],
        ]);

        $request = $this->httpClient->getLastRequest();
        $this->assertSame('organization,organization_prospect_stage', $request['params']['include']);
    }

    public function testValidIncludesAsStringPass(): void
    {
        $this->httpClient->addResponse(200, ['data' => []]);

        $this->client->prospects->list([
            'include' => 'organization,organization_prospect_stage',
        ]);

        $request = $this->httpClient->getLastRequest();
        $this->assertSame('organization,organization_prospect_stage', $request['params']['include']);
    }

    public function testInvalidIncludeThrowsException(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid include(s): nonexistent');

        $this->client->prospects->list([
            'include' => ['nonexistent'],
        ]);
    }

    public function testInvalidIncludeListsAvailableIncludes(): void
    {
        try {
            $this->client->prospects->list([
                'include' => ['bad_include'],
            ]);
            $this->fail('Expected InvalidArgumentException');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('Available includes for this resource:', $e->getMessage());
            $this->assertStringContainsString('organization', $e->getMessage());
            $this->assertStringContainsString('organization_prospect_stage', $e->getMessage());
        }
    }

    public function testMixedValidAndInvalidIncludesThrows(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid include(s): bad_one');

        $this->client->prospects->list([
            'include' => ['organization', 'bad_one'],
        ]);
    }

    public function testAnIncludeInAnyFormIsValidatedAndSentOnAReadAndAWrite(): void
    {
        $text = static fn(string $text): \Stringable => new class ($text) implements \Stringable {
            public function __construct(private readonly string $text) {}

            public function __toString(): string
            {
                return $this->text;
            }
        };

        foreach ([
            'line_items,taxes' => static fn() => [
                new \ArrayObject(['line_items', 'taxes']),
                (static fn(): \Generator => yield from ['line_items', 'taxes'])(),
                [$text('line_items'), 'taxes'],
                $text('line_items,taxes'),
            ],
            'contract' => static fn() => [EntityManifest::from('contract'), [EntityManifest::from('contract')], new \ArrayObject([EntityManifest::from('contract')])],
        ] as $sent => $forms) {
            foreach ([
                fn(mixed $include) => $this->client->invoices->list(['include' => $include]),
                fn(mixed $include) => $this->client->invoices->retrieve('org_inv_1', ['include' => $include]),
                fn(mixed $include) => $this->client->invoices->create(['include' => $include]),
                fn(mixed $include) => $this->client->invoices->update('org_inv_1', ['include' => $include]),
                fn(mixed $include) => $this->client->invoices->delete('org_inv_1', ['include' => $include]),
            ] as $call) {
                foreach ($forms() as $include) {
                    $call($include);
                    $this->assertSame($sent, $this->httpClient->getLastRequest()['params']['include']);
                }
            }
        }
    }

    public function testAnIncludeIsMadeSendableOnAWriteThatValidatesNone(): void
    {
        foreach (['POST', 'PUT', 'PATCH'] as $method) {
            $this->client->getRequestor()->request($method, '/x', ['include' => new \ArrayObject([EntityManifest::from('contract')]), 'a' => 1]);

            $this->assertSame(['include' => 'contract', 'a' => 1], $this->httpClient->getLastRequest()['params']);
        }
    }

    public function testAnIncludeNoQueryCanCarryIsRefused(): void
    {
        foreach ([new \DateTimeImmutable(), static fn() => 1, new \ArrayObject(['nonexistent']), 5, true] as $include) {
            foreach ([
                fn() => $this->client->invoices->retrieve('org_inv_1', ['include' => $include]),
                fn() => $this->client->invoices->create(['include' => $include]),
            ] as $call) {
                try {
                    $call();
                    $this->fail(get_debug_type($include) . ' was sent.');
                } catch (InvalidArgumentException $e) {
                    $this->assertStringContainsString('nclude', $e->getMessage());
                    $this->assertSame(0, $this->httpClient->getRequestCount());
                }
            }
        }
    }

    public function testAnIncludeWhoseListHoldsNoTextIsRefused(): void
    {
        foreach (['null' => [null, 'line_items'], 'array' => [['line_items']], 'int' => new \ArrayObject([5]), 'bool' => ['line_items', true]] as $type => $include) {
            foreach ([
                fn() => $this->client->invoices->list(['include' => $include]),
                fn() => $this->client->invoices->create(['include' => $include]),
            ] as $call) {
                try {
                    $call();
                    $this->fail("{$type} was sent.");
                } catch (InvalidArgumentException $e) {
                    $this->assertStringContainsString("\"include\" holds a value of type {$type} in its list.", $e->getMessage());
                    $this->assertSame(0, $this->httpClient->getRequestCount());
                }
            }
        }
    }

    public function testAFalseInTheListOfIncludesIsLeftOutAsAnEmptyTextIs(): void
    {
        foreach ([['line_items', false], ['', false, 'line_items'], new \ArrayObject([false, 'line_items'])] as $include) {
            foreach ([
                fn() => $this->client->invoices->list(['include' => $include]),
                fn() => $this->client->invoices->retrieve('org_inv_1', ['include' => $include]),
                fn() => $this->client->invoices->create(['include' => $include]),
            ] as $call) {
                $call();
                $this->assertSame('line_items', $this->httpClient->getLastRequest()['params']['include']);
            }
        }
    }

    public function testNoIncludeParamPassesSilently(): void
    {
        $this->httpClient->addResponse(200, ['data' => []]);

        $this->client->prospects->list();

        $request = $this->httpClient->getLastRequest();
        $this->assertArrayNotHasKey('include', $request['params'] ?? []);
    }

    public function testEmptyIncludeArrayPassesSilently(): void
    {
        $this->httpClient->addResponse(200, ['data' => []]);

        $this->client->prospects->list(['include' => []]);

        $this->addToAssertionCount(1);
    }

    public function testIncludeValidationOnRetrieve(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->client->prospects->retrieve('org_pros_xxx', [
            'include' => ['bad_include'],
        ]);
    }

    public function testIncludeValidationOnCreate(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->client->prospects->create([
            'title' => 'Test',
            'include' => ['bad_include'],
        ]);
    }

    public function testIncludeValidationOnUpdate(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->client->prospects->update('org_pros_xxx', [
            'title' => 'Test',
            'include' => ['bad_include'],
        ]);
    }

    public function testIncludeValidationOnDelete(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->client->prospects->delete('org_pros_xxx', [
            'include' => ['bad_include'],
        ]);
    }

    public function testArrayFormatNormalizedToCommaString(): void
    {
        $this->httpClient->addResponse(200, ['data' => []]);

        $this->client->prospects->list([
            'include' => ['organization', 'deleted_by_user'],
        ]);

        $request = $this->httpClient->getLastRequest();
        $this->assertSame('organization,deleted_by_user', $request['params']['include']);
    }

    public function testSingleIncludeAsStringPasses(): void
    {
        $this->httpClient->addResponse(200, ['data' => []]);

        $this->client->prospects->list([
            'include' => 'organization',
        ]);

        $request = $this->httpClient->getLastRequest();
        $this->assertSame('organization', $request['params']['include']);
    }

    public function testInvalidIncludeAsStringThrows(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid include(s): fake');

        $this->client->prospects->list([
            'include' => 'fake',
        ]);
    }
}
