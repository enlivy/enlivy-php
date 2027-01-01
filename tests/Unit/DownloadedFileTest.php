<?php

declare(strict_types=1);

namespace Enlivy\Tests\Unit;

use Enlivy\ApiResponse;
use Enlivy\DownloadedFile;
use Enlivy\EnlivyClient;
use Enlivy\EnlivyPortalClient;
use Enlivy\Exception\ApiException;
use Enlivy\Tests\Mock\MockHttpClient;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class DownloadedFileTest extends TestCase
{
    #[DataProvider('dispositions')]
    public function testTheNameIsTheOneTheHeaderStates(?string $name, string $disposition): void
    {
        self::assertSame($name, $this->file(['Content-Disposition' => $disposition])->name);
    }

    /** @return iterable<string, array{string|null, string}> */
    public static function dispositions(): iterable
    {
        yield 'a plain name' => ['invoice.pdf', 'attachment; filename=invoice.pdf'];
        yield 'a quoted name' => ['invoice 1;a.pdf', 'attachment; filename="invoice 1;a.pdf"'];
        yield 'an escaped quote' => ['a"b.pdf', 'attachment; filename="a\"b.pdf"'];
        yield 'the extended name first' => ['factură 1.pdf', "attachment; filename=\"factura 1.pdf\"; filename*=utf-8''factur%C4%83%201.pdf"];
        yield 'the extended name before the plain one' => ['ă.pdf', "attachment; filename*=UTF-8'ro'%C4%83.pdf; filename=a.pdf"];
        yield 'an extended name in ISO-8859-1' => ['é.pdf', "attachment; filename*=iso-8859-1''%E9.pdf"];
        yield 'an extended name that is not its character set' => ['a.pdf', "attachment; filename=a.pdf; filename*=utf-8''%E9.pdf"];
        yield 'an extended name in another character set' => ['a.pdf', "attachment; filename=a.pdf; filename*=koi8-r''%E9.pdf"];
        yield 'an extended name that names nothing' => ['a.pdf', "attachment; filename=a.pdf; filename*=utf-8''..%2F"];
        yield 'any letter case and spacing' => ['a.pdf', 'ATTACHMENT ;FileName = a.pdf '];
        yield 'a name inside another value' => ['b.pdf', 'attachment; note="; filename=a.pdf"; filename=b.pdf'];
        yield 'stated twice' => ['a.pdf', 'attachment; filename=a.pdf; filename=b.pdf'];
        yield 'bytes that are not UTF-8' => ['é.pdf', "attachment; filename=\"\xE9.pdf\""];
        yield 'a directory' => ['passwd', 'attachment; filename="../../etc/passwd"'];
        yield 'a directory in the extended name' => ['a.php', "attachment; filename*=utf-8''..%2F..%5Cwww%2Fa.php"];
        yield 'a directory of Windows' => ['a.exe', 'attachment; filename=C:\\\\temp\\\\a.exe'];
        yield 'control characters' => ['a.pdf', "attachment; filename*=utf-8''a%00%0D%0A.p%7Fdf"];
        yield 'marks that hide the ending' => ['invoicefdp.exe', "attachment; filename*=utf-8''invoice%E2%80%AEfdp%E2%80%8B.exe%E2%80%A8%E2%80%A9"];
        yield 'dots a mark hides' => [null, "attachment; filename*=utf-8''..%E2%80%8B"];
        yield 'dots a control character hides' => [null, "attachment; filename*=utf-8''.%00."];
        yield 'only a directory' => [null, 'attachment; filename="a/"'];
        yield 'a directory above' => [null, 'attachment; filename=".."'];
        yield 'a blank name' => [null, 'attachment; filename="  "'];
        yield 'no name' => [null, 'attachment'];
        yield 'an empty header' => [null, ''];
    }

    public function testWhatTheAnswerDoesNotStateIsNull(): void
    {
        $file = $this->file([]);

        self::assertSame(['DATA', null, null, null], [$file->contents, $file->name, $file->contentType, $file->requestReference]);
    }

    public function testWhatTheAnswerStatesIsKept(): void
    {
        $file = $this->file(['content-type' => 'text/xml; charset=utf-8', 'x-request-id' => 'req_1', 'content-disposition' => 'attachment; filename=a.xml']);

        self::assertSame(['a.xml', 'text/xml; charset=utf-8', 'req_1'], [$file->name, $file->contentType, $file->requestReference]);
    }

    public function testUsedAsTextItIsTheContents(): void
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'enlivy');

        try {
            file_put_contents($path, $this->file([]));
            self::assertSame('DATA', file_get_contents($path));
        } finally {
            unlink($path);
        }

        $this->expectOutputString('DATA');
        echo $this->file([]);
    }

    public function testAFileThatIsJsonIsNotReadAsJson(): void
    {
        $contents = '[' . implode(',', array_fill(0, 500_000, '[1]')) . ']';
        $http = (new MockHttpClient());
        $client = new EnlivyClient(['api_key' => '1|a', 'organization_id' => 'org_1', 'http_client' => $http]);
        memory_reset_peak_usage();
        $before = memory_get_usage();

        $http->addRawResponse(200, $contents, ['content-disposition' => ['attachment; filename=a.json']]);
        $file = $client->invoices->download('org_inv_1');

        self::assertSame($contents, $file->contents);
        self::assertLessThan(1_000_000, memory_get_peak_usage() - $before);
    }

    public function testAFailureKeepsItsJsonWhateverItsHeaders(): void
    {
        $file = ['Content-Disposition' => 'attachment; filename=a.json'];

        self::assertNull(ApiResponse::fromRaw(200, $file, '{"a":1}')->json);
        self::assertSame(['a' => 1], ApiResponse::fromRaw(404, $file, '{"a":1}')->json);
        self::assertSame(['a' => 1], ApiResponse::fromRaw(200, [], '{"a":1}')->json);
    }

    public function testAnEmptyAnswerIsNoFile(): void
    {
        $http = (new MockHttpClient())->addRawResponse(200, '', ['Content-Disposition' => 'attachment; filename=a.pdf']);
        $client = new EnlivyClient(['api_key' => '1|a', 'organization_id' => 'org_1', 'http_client' => $http]);

        $this->expectException(ApiException::class);
        $this->expectExceptionMessage('the file is empty');
        $client->invoices->download('org_inv_1');
    }

    /** A framework writes what is JsonSerializable as JSON, so a response made of the file would not hold its bytes. */
    public function testItIsNoJson(): void
    {
        $file = $this->file(['Content-Type' => 'text/csv']);

        self::assertNotInstanceOf(\JsonSerializable::class, $file);
        self::assertSame('{"contents":"DATA","name":null,"contentType":"text\/csv","requestReference":null}', json_encode($file));
    }

    public function testAFileGivenToAnUploadIsItsText(): void
    {
        $http = new MockHttpClient();
        $client = new EnlivyClient(['api_key' => '1|a', 'organization_id' => 'org_1', 'http_client' => $http]);

        $client->files->create(['a' => $this->file([]), 'file' => new \CURLStringFile('b', 'b.txt')]);
        self::assertSame('DATA', (string) $http->getLastRequest()['request']->multipart['a']);
    }

    public function testEveryDownloadOfBothClientsAnswersAFile(): void
    {
        $called = 0;

        foreach (['core' => EnlivyClient::class, 'portal' => EnlivyPortalClient::class] as $lane => $client) {
            $http = new MockHttpClient();
            $sdk = new $client(($lane === 'core' ? ['api_key' => '1|a'] : ['portal_token' => 'a']) + ['organization_id' => 'org_1', 'http_client' => $http]);

            preg_match_all('/@property(?:-read)? \S+ \$(\w+)/', (string) (new \ReflectionClass($client))->getDocComment(), $services);

            foreach ($services[1] as $name) {
                foreach ((new \ReflectionClass($sdk->{$name}))->getMethods(\ReflectionMethod::IS_PUBLIC) as $method) {
                    $answers = (string) $method->getReturnType();
                    self::assertNotSame('string', $answers, "{$name}->{$method->getName()}()");

                    if ($answers !== DownloadedFile::class) {
                        continue;
                    }

                    $http->addRawResponse(200, '%PDF', ['Content-Disposition' => 'attachment; filename=a.pdf']);
                    $params = array_map(static fn(\ReflectionParameter $param): mixed => match (true) {
                        $param->isDefaultValueAvailable() => $param->getDefaultValue(),
                        (string) $param->getType() === 'int' => 1,
                        (string) $param->getType() === 'array' => [],
                        default => 'id_1',
                    }, $method->getParameters());
                    $file = $method->invokeArgs($sdk->{$name}, $params);

                    self::assertSame(['%PDF', 'a.pdf'], [$file->contents, $file->name], "{$name}->{$method->getName()}()");
                    $called++;
                }
            }
        }

        self::assertSame(38, $called);
    }

    /** @param array<string, string> $headers */
    private function file(array $headers): DownloadedFile
    {
        return DownloadedFile::fromAnswer(ApiResponse::fromRaw(200, $headers, 'DATA'));
    }
}
