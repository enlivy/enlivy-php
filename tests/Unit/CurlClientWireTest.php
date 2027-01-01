<?php

declare(strict_types=1);

namespace Enlivy\Tests\Unit;

use Enlivy\ApiResponse;
use Enlivy\EnlivyClient;
use Enlivy\Enums\Receipt\Directions;
use Enlivy\Exception\ApiConnectionException;
use Enlivy\Exception\ApiException;
use Enlivy\Exception\InvalidArgumentException;
use Enlivy\HttpClient\CurlClient;
use Enlivy\HttpClient\HttpClientInterface;
use Enlivy\HttpClient\HttpRequest;
use Enlivy\Util\RequestOptions;
use Enlivy\Util\Upload;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use PHPUnit\Framework\TestCase;

/** What leaves this library, read by a server on this machine. */
final class CurlClientWireTest extends TestCase
{
    /** @var resource */
    private static $server;

    private static string $url;

    public static function setUpBeforeClass(): void
    {
        $socket = stream_socket_server('tcp://127.0.0.1:0');
        $address = (string) stream_socket_get_name($socket, false);
        fclose($socket);

        self::$url = "http://{$address}";
        self::$server = proc_open(
            [PHP_BINARY, '-S', $address, dirname(__DIR__) . '/Mock/echo-server.php'],
            [['file', '/dev/null', 'r'], ['file', '/dev/null', 'w'], ['file', '/dev/null', 'w']],
            $pipes,
        );

        for ($i = 0; $i < 100; $i++) {
            if (is_resource($connection = @stream_socket_client("tcp://{$address}", $code, $message, 1))) {
                fclose($connection);

                return;
            }

            usleep(50_000);
        }

        self::fail('The local server did not start.');
    }

    public static function tearDownAfterClass(): void
    {
        proc_terminate(self::$server);
        proc_close(self::$server);
    }

    private function client(): EnlivyClient
    {
        return new EnlivyClient(['api_key' => '1|test_token', 'organization_id' => 'org_1', 'api_base' => self::$url, 'max_retries' => 0]);
    }

    /** @return array<string, mixed> */
    private function send(string $method, array $params, array $headers = [], string $path = '/x'): array
    {
        return $this->client()->getRequestor()->request($method, $path, $params, new RequestOptions(headers: $headers))->json ?? [];
    }

    public function testACallersHeaderReplacesTheDefaultWhateverItsLetterCase(): void
    {
        $sent = $this->send('POST', ['a' => 1], ['accept' => 'application/pdf', 'content-type' => 'application/vnd.api+json'])['headers'];

        self::assertSame(['application/pdf', 'application/vnd.api+json'], [$sent['accept'], $sent['content-type']]);

        $sent = $this->send('POST', ['a' => 1])['headers'];

        self::assertSame(['application/json', 'application/json'], [$sent['accept'], $sent['content-type']]);
    }

    public function testAnUploadCarriesNestedDataAndEveryFile(): void
    {
        $file = new \CURLFile(__FILE__, 'text/plain', 'a.txt');

        $sent = $this->send('POST', [
            'file' => $file,
            'line_items' => [['name' => 'A', 'tags' => ['x', 'y']], ['name' => 'B', 'is_taxed' => false]],
            'attachments' => [['document' => $file]],
            'note' => null,
        ], ['content-type' => 'application/json']);

        self::assertStringStartsWith('multipart/form-data; boundary=', $sent['headers']['content-type']);
        self::assertSame(['line_items' => [['name' => 'A', 'tags' => ['x', 'y']], ['name' => 'B', 'is_taxed' => '0']], 'note' => ''], $sent['post']);
        self::assertSame(['file' => 'a.txt', 'attachments' => [['document' => 'a.txt']]], $sent['files']);
    }

    /** The API reads an empty field as null. A form has no way to write an empty list. */
    public function testAnEmptyListBesideAFileIsRefusedByName(): void
    {
        $file = new \CURLFile(__FILE__, 'text/plain', 'a.txt');

        foreach ([['tag_ids' => []], ['line_items' => [['tag_ids' => []]]]] as $position => $field) {
            try {
                $this->send('PUT', ['file' => $file] + $field);
                self::fail('The list was left out without a word.');
            } catch (InvalidArgumentException $e) {
                self::assertStringStartsWith(['"tag_ids" is an empty array', '"line_items[0][tag_ids]" is an empty array'][$position], $e->getMessage());
            }
        }
    }

    public function testAFileInsideAListAloneIsAnUploadToo(): void
    {
        $sent = $this->send('POST', ['documents' => [['file' => new \CURLFile(__FILE__, 'text/plain', 'a.txt')]]]);

        self::assertSame(['documents' => [['file' => 'a.txt']]], $sent['files']);
    }

    public function testAFileHeldInMemoryIsAnUploadToo(): void
    {
        $file = new \CURLStringFile('DATA', 'memory.txt', 'text/plain');

        self::assertSame(['file' => 'memory.txt'], $this->send('POST', ['file' => $file])['files']);
        self::assertSame(
            ['file' => 'a.txt', 'other' => 'memory.txt'],
            $this->send('POST', ['file' => new \CURLFile(__FILE__, 'text/plain', 'a.txt'), 'other' => $file])['files'],
        );
    }

    public function testAFileInsideACollectionIsAnUploadToo(): void
    {
        $file = new \CURLFile(__FILE__, 'text/plain', 'a.txt');
        $generator = static function () use ($file): \Generator {
            yield $file;
            yield $file;
        };

        foreach ([
            'an ArrayObject' => [['files' => new \ArrayObject([$file])], ['files' => ['a.txt']]],
            'a generator' => [['files' => $generator()], ['files' => ['a.txt', 'a.txt']]],
            'at a depth' => [['rows' => [new \ArrayObject(['document' => new \ArrayIterator([$file])])]], ['rows' => [['document' => ['a.txt']]]]],
        ] as $name => [$params, $files]) {
            $sent = $this->send('POST', $params + ['note' => 'a']);

            self::assertSame($files, $sent['files'], $name);
            self::assertSame(['note' => 'a'], $sent['post'], $name);
        }
    }

    public function testACollectionWithNoFileStaysAsTheBodyWritesIt(): void
    {
        self::assertSame('{"a":{"x":1},"b":{}}', $this->send('POST', ['a' => new \ArrayObject(['x' => 1]), 'b' => new \stdClass()])['body']);
    }

    public function testAnObjectThatWritesItsOwnJsonIsSentAsItWritesIt(): void
    {
        $record = new class implements \JsonSerializable {
            public \SplFileInfo $source;

            public function __construct()
            {
                $this->source = new \SplFileInfo(__FILE__);
            }

            public function jsonSerialize(): string
            {
                return 'its own text';
            }
        };

        self::assertSame('{"a":"its own text"}', $this->send('POST', ['a' => $record])['body']);
    }

    /** @param array<string, mixed> $params */
    #[DataProvider('bodiesWithAPathInPlaceOfAFile')]
    public function testAPathInPlaceOfAFileIsRefusedWithWhatToPass(array $params, string $field): void
    {
        foreach ([$params, $params + ['file' => new \CURLStringFile('DATA', 'a.txt')]] as $body) {
            try {
                $this->send('POST', $body);
                self::fail('It was sent.');
            } catch (InvalidArgumentException $e) {
                self::assertStringStartsWith("\"{$field}\" holds a value of type Spl", $e->getMessage());
                self::assertStringContainsString('CURLFile', $e->getMessage());
                self::assertStringNotContainsString(__DIR__, $e->getMessage());
            }
        }
    }

    /** @return iterable<string, array{array<string, mixed>, string}> */
    public static function bodiesWithAPathInPlaceOfAFile(): iterable
    {
        yield 'alone' => [['document' => new \SplFileInfo(__FILE__)], 'document'];
        yield 'one that is read by its lines' => [['document' => new \SplFileObject(__FILE__)], 'document'];
        yield 'at a depth' => [['rows' => [['document' => new \SplFileInfo(__FILE__)]]], 'rows[0][document]'];
        yield 'in a collection' => [['documents' => new \ArrayObject([new \SplFileInfo(__FILE__)])], 'documents[0]'];
        yield 'in an object' => [['row' => (object) ['document' => new \SplFileInfo(__FILE__)]], 'row[document]'];
    }

    public function testAFileInsideAnObjectThatIsNoListIsRefusedByItsField(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('"row" holds a value of type stdClass');

        $this->send('POST', ['row' => (object) ['file' => new \CURLStringFile('DATA', 'a.txt')]]);
    }

    public function testAnObjectRefusedBesideAFileIsNamedByItsClass(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('"row" holds a value of type ' . ReadsNothing::class);

        $this->send('POST', ['row' => new ReadsNothing((static fn(): \Generator => yield 'a')()), 'file' => new \CURLStringFile('DATA', 'a.txt')]);
    }

    public function testABodyThatHoldsItselfIsRefusedAtOnce(): void
    {
        $collection = new \ArrayObject();
        $collection->append($collection);

        $array = ['x' => 1];
        $array['me'] = &$array;
        $array['me too'] = &$array;

        $objects = array_map(static fn(): \stdClass => new \stdClass(), range(1, 10));
        foreach ($objects as $object) {
            $object->all = $objects;
        }

        $json = new class implements \JsonSerializable {
            public function jsonSerialize(): array
            {
                return ['me' => $this];
            }
        };

        $copies = new class implements \JsonSerializable {
            public function jsonSerialize(): static
            {
                return clone $this;
            }
        };

        foreach ([
            'a collection' => $collection,
            'an array' => $array,
            'objects that hold each other' => $objects,
            'an object that writes itself' => $json,
            'an object that writes a copy of itself' => $copies,
        ] as $name => $value) {
            $startedAt = microtime(true);

            foreach ([['a' => $value], ['a' => $value, 'file' => new \CURLStringFile('DATA', 'a.txt')]] as $body) {
                try {
                    $this->send('POST', $body);
                    self::fail("{$name} was sent.");
                } catch (InvalidArgumentException $e) {
                    self::assertMatchesRegularExpression('~^"a" holds itself, or a value more than 512 levels deep~', $e->getMessage(), $name);
                }
            }

            self::assertLessThan(1.0, microtime(true) - $startedAt, $name);
        }
    }

    public function testABodyIsAsDeepAsJsonGoes(): void
    {
        $value = array_reduce(range(1, 511), static fn(mixed $inner): array => [$inner], 1);

        self::assertSame('{"a":' . str_repeat('[', 511) . '1' . str_repeat(']', 511) . '}', $this->send('POST', ['a' => $value])['body']);
    }

    /** @param callable(): mixed $value */
    #[DataProvider('valuesThatGiveTheirContentOnce')]
    public function testWhatGivesItsContentOnceIsReadOnceAndSentWhole(callable $value, string $body, array $fields): void
    {
        self::assertSame("{\"a\":{$body}}", $this->send('POST', ['a' => $value()])['body']);
        self::assertSame("{\"a\":[{\"b\":{$body}}]}", $this->send('PUT', ['a' => [(object) ['b' => $value()]]])['body']);
        self::assertSame("{\"a\":{\"0\":{$body}}}", $this->send('POST', ['a' => new \ArrayObject([$value()])])['body']);
        self::assertSame("{\"a\":{\"0\":{$body}}}", $this->send('POST', ['a' => new \ArrayIterator([$value()])])['body']);

        $sent = $this->send('POST', ['a' => $value(), 'file' => new \CURLStringFile('DATA', 'a.txt')]);
        self::assertSame([['a' => $fields], ['file' => 'a.txt']], [$sent['post'], $sent['files']]);

        [$first, $second] = $this->sentTwice(503, $value());
        self::assertSame(["{\"a\":{$body}}", "{\"a\":{$body}}"], [$first['body'], $second['body']]);

        [$first, $second] = $this->sentTwice(401, $value());
        self::assertSame(["{\"a\":{$body}}", "{\"a\":{$body}}"], [$first['body'], $second['body']]);

        [$first, $second] = $this->sentTwice(503, new \ArrayObject(['b' => $value(), 'file' => new \CURLStringFile('DATA', 'a.txt')]));
        self::assertSame([['a' => ['b' => $fields]], $first['post'], ['a' => ['file' => 'a.txt']]], [$first['post'], $second['post'], $second['files']]);
    }

    /** @return iterable<string, array{callable(): mixed, string, array<int, mixed>}> */
    public static function valuesThatGiveTheirContentOnce(): iterable
    {
        $rows = static function (): \Generator {
            yield ['name' => 'a', 'price' => 1];
            yield ['name' => 'b', 'price' => 2];
        };
        $overHandle = static function (): \Closure {
            $handle = fopen('php://memory', 'r+');
            fwrite($handle, "a,1\nb,2\n");
            rewind($handle);

            return static function () use ($handle): \Generator {
                while (is_array($row = fgetcsv($handle, escape: ''))) {
                    yield ['name' => $row[0], 'price' => (int) $row[1]];
                }
            };
        };

        $body = '[{"name":"a","price":1},{"name":"b","price":2}]';
        $fields = [['name' => 'a', 'price' => '1'], ['name' => 'b', 'price' => '2']];

        yield 'a generator' => [$rows, $body, $fields];
        yield 'an iterator over a generator' => [static fn() => new \IteratorIterator($rows()), $body, $fields];
        yield 'an iterator that never goes back' => [static fn() => new \NoRewindIterator(new \ArrayIterator(iterator_to_array($rows()))), $body, $fields];
        yield 'an object that writes a generator as JSON' => [static fn() => new WritesItsRows(self::always($rows())), $body, $fields];
        yield 'a lazy collection over an open handle' => [static fn() => new WritesItsRows($overHandle()), $body, $fields];
        yield 'a lazy collection that is also a text' => [static fn() => new WritesItsRowsAndText($overHandle()), $body, $fields];
        yield 'a collection over an open handle' => [static fn() => new ReadsItsRows($overHandle()), $body, $fields];
        yield 'a collection over an open handle that is also a text' => [static fn() => new ReadsItsRowsAsText($overHandle()), $body, $fields];
        yield 'a queue that gives its items away' => [static function () use ($rows): \SplQueue {
            $queue = new \SplQueue();
            $queue->setIteratorMode(\SplDoublyLinkedList::IT_MODE_DELETE);
            array_map($queue->push(...), iterator_to_array($rows()));

            return $queue;
        }, $body, $fields];
    }

    /** @return \Closure(): \Generator */
    private static function always(\Generator $rows): \Closure
    {
        return static fn(): \Generator => $rows;
    }

    /** @return list<array<string, mixed>> What reached the server, the first of them answered with the status */
    private function sentTwice(int $status, mixed $value): array
    {
        $http = new class ($status) implements HttpClientInterface {
            /** @var list<array<string, mixed>> */
            public array $reached = [];

            public function __construct(private readonly int $status) {}

            public function send(HttpRequest $request): ApiResponse
            {
                if (str_ends_with($request->url, '/oauth/token')) {
                    return ApiResponse::fromRaw(200, [], '{"access_token":"eat_2"}');
                }

                $answer = (new CurlClient())->send($request);
                $this->reached[] = $answer->json ?? [];

                return count($this->reached) === 1 ? ApiResponse::fromRaw($this->status, [], '{}') : $answer;
            }
        };
        $client = new EnlivyClient([
            'access_token' => 'eat_1', 'refresh_token' => 'ert_1', 'client_id' => 'oac_1', 'client_secret' => 'secret',
            'api_base' => self::$url, 'http_client' => $http,
        ]);

        $client->getRequestor()->request('POST', '/x', ['a' => $value], new RequestOptions(idempotencyKey: 'k1'));
        self::assertCount(2, $http->reached);

        return $http->reached;
    }

    public function testAnObjectIsAskedForItsJsonOnce(): void
    {
        $counted = new class implements \JsonSerializable {
            public int $calls = 0;

            public function jsonSerialize(): array
            {
                $this->calls++;

                return ['x' => 1];
            }
        };

        $this->sentTwice(503, [$counted, $counted]);

        self::assertSame(1, $counted->calls);
    }

    public function testWhatCanBeReadAgainIsSentAsJsonWritesIt(): void
    {
        $own = new class (['x' => 1]) extends \ArrayObject implements \JsonSerializable {
            public function jsonSerialize(): static
            {
                return $this;
            }
        };
        $record = new class implements \JsonSerializable {
            public string $name = 'a';

            protected string $hidden = 'b';

            public function jsonSerialize(): static
            {
                return $this;
            }
        };
        $body = [
            'a' => new \ArrayObject(['x' => 1]),
            'b' => new \ArrayIterator([1, 2]),
            'c' => (object) ['q' => 1],
            'd' => new \ArrayObject(),
            'e' => new \DateTime('2026-01-01', new \DateTimeZone('UTC')),
            'f' => new ReadsItsRows(static fn(): \Generator => yield from [1, 2]),
            'g' => new \ArrayObject([5 => 'a', 6 => new WritesItsRows(static fn(): array => [])]),
            'h' => $own,
            'i' => $record,
            'j' => Directions::from('inbound'),
            'k' => new \EmptyIterator(),
            'l' => [3 => (object) []],
        ];

        self::assertSame(
            '{"a":{"x":1},"b":{"0":1,"1":2},"c":{"q":1},"d":{},"e":{"date":"2026-01-01 00:00:00.000000","timezone_type":3,"timezone":"UTC"},'
            . '"f":{"name":"rows"},"g":{"5":"a","6":[]},"h":{"x":1},"i":{"name":"a"},"j":"inbound","k":{},"l":{"3":{}}}',
            $this->send('POST', $body)['body'],
        );
        self::assertSame((string) json_encode($body), $this->send('POST', $body)['body']);
    }

    public function testAGeneratorOfNothingIsAnEmptyList(): void
    {
        self::assertSame('{"a":[]}', $this->send('POST', ['a' => (static fn(): \Generator => yield from [])()])['body']);
    }

    public function testAFileInACollectionThatIsAlsoATextIsAnUpload(): void
    {
        $rows = static fn(): array => [new \CURLStringFile('DATA', 'a.txt')];

        foreach ([new WritesItsRowsAndText($rows), new ReadsItsRowsAsText($rows)] as $value) {
            self::assertSame(['a' => ['a.txt']], $this->send('POST', ['a' => $value])['files']);
        }
    }

    public function testAFileAnObjectWritesInItsJsonIsAnUpload(): void
    {
        $file = new \CURLFile(__FILE__, 'text/plain', 'a.txt');

        $sent = $this->send('POST', ['a' => new WritesItsRows(static fn(): array => ['document' => $file, 'name' => 'x'])]);

        self::assertSame([['a' => ['name' => 'x']], ['a' => ['document' => 'a.txt']]], [$sent['post'], $sent['files']]);
        self::assertStringNotContainsString(__DIR__, $sent['body']);
    }

    public function testAPathAnObjectWritesInItsJsonIsRefused(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('"a[document]" holds a value of type SplFileInfo, which is not sent as a file. Pass a CURLFile: new \CURLFile($path, $mimeType, $originalName).');

        $this->send('POST', ['a' => new WritesItsRows(static fn(): array => ['document' => new \SplFileInfo(__FILE__)])]);
    }

    public function testAGeneratorReadBeforeIsRefusedByItsField(): void
    {
        foreach ([
            static fn(\Generator $rows): \Traversable => $rows,
            static fn(\Generator $rows): \Traversable => new ReadsItsRows(self::always($rows)),
        ] as $form) {
            $rows = $form((static fn(): \Generator => yield from ['a', 'b'])());

            self::assertSame('{"rows":["a","b"]}', $this->send('POST', ['rows' => $rows])['body']);

            try {
                $this->send('POST', ['rows' => $rows]);
                self::fail('It was sent empty.');
            } catch (InvalidArgumentException $e) {
                self::assertStringContainsString('"rows" holds a value of type', $e->getMessage());
                self::assertStringContainsString('has none left after it was read: pass an array', $e->getMessage());
            }
        }
    }

    #[RequiresPhpExtension('pdo_sqlite')]
    public function testADatabaseResultIsSentWholeAndRefusedOnceSpent(): void
    {
        $rows = (new \PDO('sqlite::memory:'))->query("select 'a' as name union select 'b'", \PDO::FETCH_ASSOC)->getIterator();

        self::assertSame('{"rows":[{"name":"a"},{"name":"b"}]}', $this->send('POST', ['rows' => $rows])['body']);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('"rows" holds a value of type InternalIterator, which could not be read. A collection that gives its items once has none left after it was read');

        $this->send('POST', ['rows' => $rows]);
    }

    /** @param callable(): \Traversable<mixed, mixed> $rows */
    #[DataProvider('collectionsThatThrow')]
    public function testWhatACollectionThrowsPassesOnAsItIs(callable $rows, string $class, string $message): void
    {
        try {
            $this->send('POST', ['rows' => $rows()]);
            self::fail('It was sent.');
        } catch (\Exception $e) {
            self::assertSame([$class, $message], [$e::class, $e->getMessage()]);
        }
    }

    /** @return iterable<string, array{callable(): \Traversable<mixed, mixed>, class-string, string}> */
    public static function collectionsThatThrow(): iterable
    {
        yield 'from its own code' => [static function (): \Generator {
            yield 'a';
            throw new \Exception('its own');
        }, \Exception::class, 'its own'];
        yield 'from PHP, in a class of its own' => [static fn() => new \LimitIterator(new \ArrayIterator([1]), 5), \OutOfBoundsException::class, 'Seek position 5 is out of range'];
    }

    public function testAPlainBodyIsNotCopied(): void
    {
        $body = ['line_items' => array_map(static fn(int $i): array => ['name' => "n{$i}", 'tax' => ['id' => $i, 'rates' => [$i, 2]]], range(1, 5000))];
        $cost = memory_get_usage();
        $copy = unserialize(serialize($body));
        $cost = memory_get_usage() - $cost;
        self::assertSame($body, $copy);

        memory_reset_peak_usage();
        $before = memory_get_usage();
        [$opened, $holdsFile] = Upload::opened($body);

        self::assertFalse($holdsFile);
        self::assertSame($body, $opened);
        self::assertLessThan($cost / 100, memory_get_usage() - $before);
        self::assertLessThan($cost / 5, memory_get_peak_usage() - $before);
    }

    public function testABodyReachesNoVariableOfTheCaller(): void
    {
        $collection = new \ArrayObject([new \CURLStringFile('DATA', 'a.txt')]);
        $rows = (static fn(): \Generator => yield 'a')();
        $object = new \stdClass();
        $object->rows = &$rows;

        self::assertSame(['f' => [['a.txt']]], $this->send('POST', ['f' => [&$collection]])['files']);
        self::assertSame('{"o":{"rows":["a"]}}', $this->send('POST', ['o' => &$object])['body']);
        self::assertInstanceOf(\ArrayObject::class, $collection);
        self::assertInstanceOf(\Generator::class, $rows);
        self::assertInstanceOf(\Generator::class, $object->rows);
    }

    public function testWhatGoesBesideAFileIsSentAsTextOrRefused(): void
    {
        $file = new \CURLStringFile('DATA', 'memory.txt');
        $text = new class {
            public function __toString(): string
            {
                return 'a note';
            }
        };

        self::assertSame(
            ['direction' => 'inbound', 'note' => 'a note', 'count' => '5', 'tags' => ['a', 'b'], 'rows' => '2 rows', 'row' => ['x' => '1']],
            $this->send('POST', [
                'file' => $file,
                'direction' => Directions::from('inbound'),
                'note' => $text,
                'count' => 5,
                'tags' => new \ArrayObject(['a', 'b']),
                'rows' => new WritesItsRowsAndText(static fn(): array => [1, 2]),
                'row' => new WritesItsRows(static fn(): array => ['x' => 1]),
            ])['post'],
        );

        foreach ([new \stdClass(), new \DateTimeImmutable(), static fn() => 1] as $value) {
            try {
                $this->send('POST', ['file' => $file, 'details' => ['value' => $value]]);
                self::fail(get_debug_type($value) . ' was sent.');
            } catch (InvalidArgumentException $e) {
                self::assertStringContainsString('"details[value]"', $e->getMessage());
            }
        }
    }

    public function testTheHostsArgumentSeparatorDoesNotReachTheUrl(): void
    {
        $before = ini_set('arg_separator.output', '&amp;');

        try {
            self::assertSame('/x?a=1&b=2', $this->send('GET', ['a' => 1, 'b' => 2])['uri']);
        } finally {
            ini_set('arg_separator.output', (string) $before);
        }
    }

    #[DataProvider('refusedDownloads')]
    public function testADownloadNeverReturnsARedirectOrAnErrorAsTheFile(int $status): void
    {
        try {
            $this->client()->getRequestor()->requestRaw('GET', "/status/{$status}");
            self::fail('The page was returned as the file.');
        } catch (ApiException $e) {
            self::assertSame($status, $e->statusCode);
        }
    }

    /** @return iterable<string, array{int}> */
    public static function refusedDownloads(): iterable
    {
        yield 'moved' => [301];
        yield 'found' => [302];
        yield 'server error' => [500];
    }

    public function testTheClientAnswersWhatCameBackAndThrowsForNoStatus(): void
    {
        foreach ([200, 302, 401, 404, 429, 500] as $status) {
            $answer = (new CurlClient())->send(new HttpRequest('GET', self::$url . "/status/{$status}"));

            self::assertSame([$status, '<html>moved</html>', (string) $status], [$answer->statusCode, $answer->body, $answer->getHeader('X-Status')]);
        }
    }

    public function testTheClientFollowsNoRedirect(): void
    {
        $answer = (new CurlClient())->send(new HttpRequest('GET', self::$url . '/redirect'));

        self::assertSame([302, '/elsewhere'], [$answer->statusCode, $answer->getHeader('Location')]);
    }

    public function testTheClientWaitsAsLongAsTheRequestSays(): void
    {
        $silent = stream_socket_server('tcp://127.0.0.1:0');
        $start = microtime(true);

        try {
            (new CurlClient())->send(new HttpRequest('GET', 'http://' . stream_socket_get_name($silent, false), timeout: 1));
            self::fail('An answer came from a server that gives none.');
        } catch (ApiConnectionException) {
            self::assertLessThan(5, microtime(true) - $start);
        }
    }

    public function testNoAnswerIsAConnectionFailure(): void
    {
        $this->expectException(ApiConnectionException::class);

        (new CurlClient())->send(new HttpRequest('GET', 'http://127.0.0.1:1'));
    }

    public function testADownloadKeepsWhatItsAnswerSaysOfTheFile(): void
    {
        $file = $this->client()->invoices->download('org_inv_1');

        self::assertSame(["%PDF-1.7\0\xff", 'factură 1.pdf', 'application/pdf', 'req_1'], [$file->contents, $file->name, $file->contentType, $file->requestReference]);
    }

    public function testAFileOfAnUploadIsReadFromTheDiskAsItIsSent(): void
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'enlivy');
        file_put_contents($path, str_repeat('a', 8_000_000));
        memory_reset_peak_usage();
        $before = memory_get_usage();

        try {
            $sent = $this->send('POST', ['file' => new \CURLFile($path, 'text/plain', 'large.txt')]);

            self::assertSame(['file' => 'large.txt'], $sent['files']);
            self::assertLessThan(1_000_000, memory_get_peak_usage() - $before);
        } finally {
            unlink($path);
        }
    }
}

class ReadsItsRows implements \IteratorAggregate
{
    public string $name = 'rows';

    /** @param \Closure(): iterable<mixed> $rows */
    public function __construct(protected readonly \Closure $rows) {}

    public function getIterator(): \Traversable
    {
        $rows = ($this->rows)();

        return is_array($rows) ? new \ArrayIterator($rows) : $rows;
    }
}

class WritesItsRows extends ReadsItsRows implements \JsonSerializable
{
    /** @return array<mixed> */
    public function jsonSerialize(): array
    {
        return iterator_to_array($this);
    }
}

final class WritesItsRowsAndText extends WritesItsRows implements \Stringable
{
    public function __toString(): string
    {
        return iterator_count($this) . ' rows';
    }
}

final class ReadsItsRowsAsText extends ReadsItsRows implements \Stringable
{
    public function __toString(): string
    {
        return 'a text';
    }
}

final class ReadsNothing
{
    public function __construct(public mixed $rows) {}
}
