<?php

declare(strict_types=1);

namespace Enlivy\Tests\Unit;

use Enlivy\EnlivyClient;
use Enlivy\EnlivyObject;
use Enlivy\EnlivyPortalClient;
use Enlivy\Enums\Receipt\Directions;
use Enlivy\Exception\InvalidArgumentException;
use Enlivy\Tests\Mock\MockHttpClient;
use Enlivy\Util\Text;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use PHPUnit\Framework\TestCase;

final class EmptyParameterTest extends TestCase
{
    private MockHttpClient $http;

    private EnlivyClient $client;

    protected function setUp(): void
    {
        $this->http = new MockHttpClient();
        $this->client = new EnlivyClient(['api_key' => '1|test_token', 'organization_id' => 'org_default', 'http_client' => $this->http]);
    }

    /** @param callable(EnlivyClient): mixed $call */
    #[DataProvider('callsAnEmptyValueWouldWiden')]
    public function testAnEmptyValueNeverWidensACall(callable $call, string $key): void
    {
        try {
            $call($this->client);
            self::fail('The call was sent without its ' . $key);
        } catch (InvalidArgumentException $e) {
            self::assertStringContainsString("\"{$key}\"", $e->getMessage());
            self::assertSame(0, $this->http->getRequestCount());
        }
    }

    /** @return iterable<string, array{callable(EnlivyClient): mixed, string}> */
    public static function callsAnEmptyValueWouldWiden(): iterable
    {
        yield 'a purge of no entities' => [static fn(EnlivyClient $c) => $c->trashedItems->purge(['entities' => []]), 'entities'];
        yield 'a purge of null' => [static fn(EnlivyClient $c) => $c->trashedItems->purge(['entities' => null]), 'entities'];
        yield 'a purge of a list of nulls' => [static fn(EnlivyClient $c) => $c->trashedItems->purge(['entities' => [null, []]]), 'entities'];
        yield 'a list of no ids' => [static fn(EnlivyClient $c) => $c->invoices->list(['ids' => []]), 'ids'];
        yield 'a list of a null id' => [static fn(EnlivyClient $c) => $c->invoices->list(['ids' => [null]]), 'ids'];
        yield 'a delete with an empty value' => [static fn(EnlivyClient $c) => $c->taskStages->delete('org_task_stage_1', ['move_to_organization_task_stage_id' => null]), 'move_to_organization_task_stage_id'];
        yield 'a delete with an empty text' => [static fn(EnlivyClient $c) => $c->taskStages->delete('org_task_stage_1', ['move_to_organization_task_stage_id' => '']), 'move_to_organization_task_stage_id'];
        yield 'a delete with a blank text' => [static fn(EnlivyClient $c) => $c->engagementOptOuts->delete('org_eng_opt_1', ['organization_engagement_list_id' => ' ']), 'organization_engagement_list_id'];
        yield 'a purge of empty texts' => [static fn(EnlivyClient $c) => $c->trashedItems->purge(['entities' => ['', null]]), 'entities'];
        yield 'a purge of a collection of nothing' => [static fn(EnlivyClient $c) => $c->trashedItems->purge(['entities' => new \ArrayObject()]), 'entities'];
        yield 'a list of a collection of no ids' => [static fn(EnlivyClient $c) => $c->invoices->list(['ids' => new \ArrayObject()]), 'ids'];
        foreach (['nothing' => '', 'a space' => ' ', 'a no-break space' => "\u{A0}", 'a zero width space' => "\u{200B}", 'invisible characters in a row' => "\u{200B}\u{FEFF}\u{A0}", 'a byte order mark' => "\u{FEFF}", 'an ideographic space' => "\u{3000}", 'a form feed' => "\f"] as $name => $blank) {
            yield "a list of one id that is {$name}" => [static fn(EnlivyClient $c) => $c->checkoutSessions->list(['ids' => [$blank]]), 'ids'];
            yield "a delete narrowed by {$name}" => [static fn(EnlivyClient $c) => $c->engagementOptOuts->delete('org_eng_opt_1', ['organization_engagement_list_id' => $blank]), 'organization_engagement_list_id'];
        }
        yield 'a delete narrowed by an object written as nothing' => [static fn(EnlivyClient $c) => $c->engagementOptOuts->delete('org_eng_opt_1', ['organization_engagement_list_id' => self::textElement('')]), 'organization_engagement_list_id'];
        yield 'a delete narrowed by an enum of nothing' => [static fn(EnlivyClient $c) => $c->engagementOptOuts->delete('org_eng_opt_1', ['organization_engagement_list_id' => EmptyValue::Nothing]), 'organization_engagement_list_id'];
        yield 'a list of a generator of no ids' => [static fn(EnlivyClient $c) => $c->invoices->list(['ids' => (static fn(): \Generator => yield from [])()]), 'ids'];
        yield 'a purge of a collection of nothing that writes itself as JSON' => [static fn(EnlivyClient $c) => $c->trashedItems->purge(['entities' => new class implements \IteratorAggregate, \JsonSerializable, \Stringable {
            public function getIterator(): \Iterator
            {
                return new \EmptyIterator();
            }

            public function jsonSerialize(): array
            {
                return [];
            }

            public function __toString(): string
            {
                return '[]';
            }
        }]), 'entities'];
        yield 'a purge of a collection of nothing that writes itself as its class' => [static fn(EnlivyClient $c) => $c->trashedItems->purge(['entities' => new class extends \ArrayObject implements \Stringable {
            public function __toString(): string
            {
                return 'Collection@1';
            }
        }]), 'entities'];
        yield 'a portal list of no ids' => [static fn() => (new EnlivyPortalClient(['portal_token' => 'p', 'organization_id' => 'org_1', 'http_client' => new MockHttpClient()]))->projects->list(['ids' => new \ArrayIterator([])]), 'ids'];
        yield 'a download of no ids' => [static fn(EnlivyClient $c) => $c->bankAccounts->downloadStatementsForMonth(['ids' => []]), 'ids'];
    }

    #[DataProvider('blankTextsOfIds')]
    public function testABlankTextOfIdsIsSentAsGiven(mixed $ids, string $sent): void
    {
        $this->client->invoices->list(['ids' => $ids]);
        self::assertSame(['ids' => $sent], $this->http->getLastRequest()['params']);

        $this->client->bankAccounts->downloadStatementsForMonth(['ids' => $ids]);
        self::assertSame(['ids' => $sent], $this->http->getLastRequest()['params']);
    }

    /** @return iterable<string, array{mixed, string}> */
    public static function blankTextsOfIds(): iterable
    {
        yield 'nothing selected' => [implode(',', []), ''];
        yield 'a space' => [' ', ' '];
        yield 'only commas' => [implode(',', [null, null]), ','];
        yield 'invisible characters' => ["\u{200B}\u{A0}", "\u{200B}\u{A0}"];
        yield 'an object written as nothing' => [self::textElement(''), ''];
        yield 'an enum of nothing' => [EmptyValue::Nothing, ''];
    }

    /** @param array<int|string, mixed> $params */
    #[DataProvider('purgesOfNoKnownKey')]
    public function testAPurgeRefusesAKeyItDoesNotTake(array $params, string $key): void
    {
        try {
            $this->client->trashedItems->purge($params);
            self::fail('The whole trash was purged.');
        } catch (InvalidArgumentException $e) {
            self::assertStringContainsString("\"{$key}\"", $e->getMessage());
            self::assertSame(0, $this->http->getRequestCount());
        }
    }

    /** @return iterable<string, array{array<int|string, mixed>, string}> */
    public static function purgesOfNoKnownKey(): iterable
    {
        yield 'a misspelled key' => [['entitles' => ['files']], 'entitles'];
        yield 'a misspelled key beside the right one' => [['entities' => ['files'], 'entity' => 'tags'], 'entity'];
        yield 'a list' => [['files'], '0'];
        yield 'a filter of lists' => [['ids' => ['org_file_1']], 'ids'];
    }

    /** @param callable(EnlivyClient, mixed): mixed $call */
    #[DataProvider('callsThatTakeAList')]
    public function testAListInAnyFormIsSentAsItsItems(callable $call, string $key): void
    {
        $forms = [
            'an iterator class' => new class implements \IteratorAggregate {
                public function getIterator(): \Iterator
                {
                    return new \ArrayIterator(['org_1', 'org_2']);
                }

                public function __toString(): string
                {
                    return '["org_1","org_2"]';
                }
            },
            'an ArrayObject' => new \ArrayObject(['org_1', 'org_2']),
            'a generator' => (static fn(): \Generator => yield from ['org_1', 'org_2'])(),
            'generators that repeat their keys' => (static function (): \Generator {
                yield from ['org_1'];
                yield from ['org_2'];
            })(),
            'texts that are objects' => array_map(static fn(string $id): \Stringable => new class ($id) implements \Stringable {
                public function __construct(private readonly string $id) {}

                public function __toString(): string
                {
                    return $this->id;
                }
            }, ['org_1', 'org_2']),
        ];

        foreach ($forms as $name => $form) {
            $call($this->client, $form);
            self::assertSame(['org_1', 'org_2'], $this->http->getLastRequest()['params'][$key], $name);
        }
    }

    /** @return iterable<string, array{callable(EnlivyClient, mixed): mixed, string}> */
    public static function callsThatTakeAList(): iterable
    {
        yield 'a list' => [static fn(EnlivyClient $c, mixed $value) => $c->invoices->list(['ids' => $value]), 'ids'];
        yield 'a purge' => [static fn(EnlivyClient $c, mixed $value) => $c->trashedItems->purge(['entities' => $value]), 'entities'];
        yield 'another delete' => [static fn(EnlivyClient $c, mixed $value) => $c->userRoleAbilities->delete('org_user_role_1', ['abilities' => $value]), 'abilities'];
        yield 'a download' => [static fn(EnlivyClient $c, mixed $value) => $c->bankAccounts->downloadStatementsForMonth(['ids' => $value]), 'ids'];
    }

    /** Iterated by its children, of which it has none, as an XML element that holds a text. */
    private static function textElement(string $text): \Stringable
    {
        return new class ($text) implements \IteratorAggregate, \Stringable {
            public function __construct(private readonly string $text) {}

            public function getIterator(): \Iterator
            {
                return new \EmptyIterator();
            }

            public function __toString(): string
            {
                return $this->text;
            }
        };
    }

    public function testAnElementThatHoldsATextIsSentAsIt(): void
    {
        $this->client->invoices->list(['status' => self::textElement('paid'), 'ids' => [self::textElement('org_inv_1')]]);
        self::assertSame(['status' => 'paid', 'ids' => ['org_inv_1']], $this->http->getLastRequest()['params']);

        $this->client->engagementOptOuts->delete('org_eng_opt_1', ['organization_engagement_list_id' => self::textElement('org_eng_list_1')]);
        self::assertSame(['organization_engagement_list_id' => 'org_eng_list_1'], $this->http->getLastRequest()['params']);
    }

    #[RequiresPhpExtension('simplexml')]
    public function testAnXmlElementIsSentAsItsText(): void
    {
        $xml = simplexml_load_string('<r><status>paid</status><id>org_inv_1</id><id>org_inv_2</id><range><from>1</from><to>2</to></range></r>');

        $this->client->invoices->list(['status' => $xml->status, 'ids' => $xml->id, 'type' => $xml->xpath('status')[0], 'currency' => $xml->range]);

        self::assertSame(
            ['status' => ['paid'], 'ids' => ['org_inv_1', 'org_inv_2'], 'type' => 'paid', 'currency' => [['from' => '1', 'to' => '2']]],
            $this->http->getLastRequest()['params'],
        );
    }

    public function testTheKeysOfACollectionAreKeptAndNoItemIsLostToOneGivenTwice(): void
    {
        $twice = (static function (): \Generator {
            yield 'paid' => 'a';
            yield 'paid' => 'b';
        })();

        $this->client->invoices->list(['status' => new \ArrayObject(['from' => 'x', 'to' => 'y']), 'type' => $twice]);

        self::assertSame(['status' => ['from' => 'x', 'to' => 'y'], 'type' => ['paid' => 'a', 0 => 'b']], $this->http->getLastRequest()['params']);
    }

    public function testAnEnumIsSentAsItsValueAtEveryDepth(): void
    {
        $this->client->invoices->list(['direction' => Directions::from('inbound'), 'type' => new \ArrayObject([[Directions::from('outbound')]])]);

        self::assertSame(['direction' => 'inbound', 'type' => [['outbound']]], $this->http->getLastRequest()['params']);
    }

    public function testAnObjectWithPublicPropertiesIsStillSentAsThem(): void
    {
        $this->client->misc->calculateBillingPackagePrice(['quantities' => (object) ['item_1' => 2, 'item_2' => (object) ['quantity' => 3]]]);

        self::assertSame(['quantities' => ['item_1' => '2', 'item_2' => ['quantity' => '3']]], $this->http->getLastRequest()['params']);
    }

    /** @param callable(EnlivyClient, mixed): mixed $call */
    #[DataProvider('callsThatTakeAList')]
    public function testAValueNoQueryCanCarryIsRefusedByName(callable $call, string $key): void
    {
        $closed = fopen('php://memory', 'r');
        fclose($closed);

        foreach ([new \stdClass(), new \SplFileInfo(__FILE__), new \SplFileObject(__FILE__), UnitValue::One, EnlivyObject::constructFrom(['id' => 'a']), static fn() => 1, fopen('php://memory', 'r'), $closed] as $value) {
            foreach ([$value, [$value], new \ArrayObject([$value])] as $form) {
                try {
                    $call($this->client, $form);
                    self::fail(get_debug_type($value) . ' was sent.');
                } catch (InvalidArgumentException $e) {
                    self::assertStringContainsString("\"{$key}\" holds a value of type", $e->getMessage());
                    self::assertSame(0, $this->http->getRequestCount());
                }
            }
        }
    }

    public function testAValueThatHoldsItselfIsRefused(): void
    {
        $object = new \stdClass();
        $object->self = $object;
        $collection = new \ArrayObject();
        $collection->append($collection);
        $deepest = array_reduce(range(1, 32), static fn(mixed $inner): array => [$inner], 'a');

        foreach ([$object, $collection, [$deepest]] as $value) {
            try {
                $this->client->invoices->list(['status' => $value]);
                self::fail('It was sent.');
            } catch (InvalidArgumentException $e) {
                self::assertStringContainsString('"status" holds itself', $e->getMessage());
                self::assertSame(0, $this->http->getRequestCount());
            }
        }

        $this->client->invoices->list(['status' => $deepest]);
        self::assertSame(1, $this->http->getRequestCount());
    }

    public function testAValueReachesNoVariableOfTheCaller(): void
    {
        $collection = new \ArrayObject(['org_inv_1']);
        $direction = Directions::from('inbound');
        $object = new \stdClass();
        $object->from = &$direction;

        $this->client->invoices->list(['ids' => [&$collection], 'direction' => &$direction, 'type' => $object]);

        self::assertSame(['ids' => [['org_inv_1']], 'direction' => 'inbound', 'type' => ['from' => 'inbound']], $this->http->getLastRequest()['params']);
        self::assertInstanceOf(\ArrayObject::class, $collection);
        self::assertSame(Directions::from('inbound'), $direction);
    }

    public function testAGeneratorReadBeforeIsRefused(): void
    {
        $ids = (static fn(): \Generator => yield from ['org_inv_1'])();
        $this->client->invoices->list(['ids' => $ids]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('"ids" holds a value of type Generator, which could not be read. A collection that gives its items once has none left after it was read');

        $this->client->invoices->list(['ids' => $ids]);
    }

    public function testADateIsRefusedWithHowToWriteIt(): void
    {
        foreach ([
            fn() => $this->client->invoices->list(['issued_at_from' => new \DateTimeImmutable('2026-01-01')]),
            fn() => $this->client->taskStages->delete('org_task_stage_1', ['move_to_organization_task_stage_id' => new \DateTimeImmutable()]),
            fn() => $this->client->trashedItems->purge(['entities' => [new \DateTimeImmutable()]]),
        ] as $call) {
            try {
                $call();
                self::fail('It was sent.');
            } catch (InvalidArgumentException $e) {
                self::assertStringContainsString("->format('Y-m-d')", $e->getMessage());
                self::assertSame(0, $this->http->getRequestCount());
            }
        }
    }

    /** @param array<int|string, mixed> $params */
    #[DataProvider('optOutDeletesOfNoKnownKey')]
    public function testAnOptOutsDeleteRefusesAKeyItDoesNotTake(array $params, string $key): void
    {
        try {
            $this->client->engagementOptOuts->delete('org_eng_opt_1', $params);
            self::fail('The address came back to every list.');
        } catch (InvalidArgumentException $e) {
            self::assertSame("engagementOptOuts->delete() takes no \"{$key}\". It takes 'organization_engagement_list_id' and 'organization_id'.", $e->getMessage());
            self::assertSame(0, $this->http->getRequestCount());
        }
    }

    /** @return iterable<string, array{array<int|string, mixed>, string}> */
    public static function optOutDeletesOfNoKnownKey(): iterable
    {
        yield 'an include beside its list' => [['organization_engagement_list_id' => 'org_eng_list_1', 'include' => 'organization_user'], 'include'];
        yield 'a misspelled key' => [['engagement_list_id' => 'org_eng_list_1'], 'engagement_list_id'];
        yield 'a list' => [['org_eng_list_1'], '0'];
    }

    public function testAnOptOutsDeleteTakesItsList(): void
    {
        $this->client->engagementOptOuts->delete('org_eng_opt_1', ['organization_engagement_list_id' => 'org_eng_list_1', 'organization_id' => 'org_2']);

        self::assertSame(['organization_engagement_list_id' => 'org_eng_list_1'], $this->http->getLastRequest()['params']);
        self::assertStringEndsWith('/organizations/org_2/engagement/opt-outs/org_eng_opt_1', $this->http->getLastRequest()['url']);
    }

    public function testAnOrganizationGivenAsNullIsTheClientsOwn(): void
    {
        foreach ([
            fn() => $this->client->invoices->delete('org_inv_1', ['organization_id' => null]),
            fn() => $this->client->trashedItems->purge(['organization_id' => null]),
            fn() => $this->client->invoices->list(['organization_id' => null]),
            fn() => $this->client->invoices->create(['organization_id' => null]),
        ] as $call) {
            $call();
            self::assertStringContainsString('/organizations/org_default/', $this->http->getLastRequest()['url']);
            self::assertSame([], $this->http->getLastRequest()['params']);
        }

        $this->client->invitationCodes->delete('inv_code_1', ['organization_id' => null]);
        self::assertSame(5, $this->http->getRequestCount());
    }

    public function testAnEmptyIncludeOnADeleteNarrowsNothing(): void
    {
        foreach ([[], '', null] as $include) {
            $this->client->invoices->delete('org_inv_1', ['include' => $include]);
        }

        self::assertSame(3, $this->http->getRequestCount());
    }

    public function testAPurgeOfAnotherOrganizationKeepsItsEntities(): void
    {
        $this->client->trashedItems->purge(['organization_id' => 'org_2', 'entities' => ['files']]);

        self::assertStringEndsWith('/organizations/org_2/trashed-items', $this->http->getLastRequest()['url']);
        self::assertSame(['entities' => ['files']], $this->http->getLastRequest()['params']);
    }

    #[DataProvider('charactersTheApiTrims')]
    public function testACharacterTheApiTrimsIsBlankAloneAndNotBesideALetter(string $character): void
    {
        self::assertTrue(Text::isBlank($character));
        self::assertTrue(Text::isBlank($character . ' ' . $character));
        self::assertTrue(Text::isBlank($character . "\u{200B}"));

        foreach ([$character . 'a', 'a' . $character, $character . 'a' . $character] as $text) {
            self::assertFalse(Text::isBlank($text));
        }
    }

    /** @return iterable<string, array{string}> */
    public static function charactersTheApiTrims(): iterable
    {
        foreach ([
            0x00, 0x09, 0x0A, 0x0B, 0x0C, 0x0D, 0x20, 0x85, 0xA0, 0xAD, 0x034F, 0x061C, 0x115F, 0x1160, 0x1680, 0x17B4, 0x17B5, 0x180E,
            ...range(0x2000, 0x200F), 0x2028, 0x2029, 0x202F, ...range(0x205F, 0x2065), ...range(0x206A, 0x206F),
            0x2800, 0x3000, 0x3164, 0xFEFF, 0xFFA0, 0x1D159, ...range(0x1D173, 0x1D17A), 0xE0020,
        ] as $codePoint) {
            yield sprintf('U+%04X', $codePoint) => [(string) mb_chr($codePoint, 'UTF-8')];
        }
    }

    public function testATextThatIsNoUtf8OrHoldsAnythingElseIsNotBlank(): void
    {
        self::assertCount(65, iterator_to_array(self::charactersTheApiTrims()));

        foreach (["\xA0", "\u{200B}\xFF", '0', ',', "\u{2010}", "\u{2066}", "\u{1F}"] as $text) {
            self::assertFalse(Text::isBlank($text), bin2hex($text));
        }

        self::assertTrue(Text::isBlank(''));
    }

    public function testAnEmptySelectionOnAListIsNoFilter(): void
    {
        $this->client->invoices->list(['status' => [], 'type' => [], 'tag_ids' => [], 'ids' => null]);

        self::assertSame(1, $this->http->getRequestCount());
    }

    public function testWhatNarrowsNothingIsStillSent(): void
    {
        $this->client->trashedItems->purge();
        $this->client->trashedItems->purge(['entities' => ['files']]);
        $this->client->invoices->list(['currency' => null, 'include' => [], 'is_downloadable' => false]);
        $this->client->invoices->update('org_inv_1', ['tag_ids' => [], 'note' => null]);

        self::assertSame(['tag_ids' => [], 'note' => null], $this->http->getLastRequest()['params']);
        self::assertSame(4, $this->http->getRequestCount());
    }
}

enum EmptyValue: string
{
    case Nothing = '';
}

enum UnitValue
{
    case One;
}
