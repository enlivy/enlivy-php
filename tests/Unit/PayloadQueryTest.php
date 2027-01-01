<?php

declare(strict_types=1);

namespace Enlivy\Tests\Unit;

use Enlivy\Util\Payload;
use PHPUnit\Framework\TestCase;

/**
 * Exists because a dropped DELETE filter is silently destructive: `trashedItems->purge()`
 * narrows an irreversible purge with `entities`, and a param that never reaches the wire
 * would empty everything instead of the subset asked for.
 */
final class PayloadQueryTest extends TestCase
{
    private function build(string $method, string $url, ?array $params): string
    {
        return Payload::of($method, $url, $params)->request([], 30)->url;
    }

    public function testDeleteParamsTravelOnTheQueryString(): void
    {
        $url = $this->build('DELETE', 'https://api.enlivy.com/organizations/o/trashed-items', [
            'entities' => ['files', 'tags'],
        ]);

        $this->assertStringContainsString('entities%5B0%5D=files', $url);
        $this->assertStringContainsString('entities%5B1%5D=tags', $url);
    }

    public function testGetParamsStillTravelOnTheQueryString(): void
    {
        $url = $this->build('GET', 'https://api.enlivy.com/organizations/o/invoices', ['limit' => 10]);

        $this->assertSame('https://api.enlivy.com/organizations/o/invoices?limit=10', $url);
    }

    public function testEmptyParamsLeaveTheUrlUntouched(): void
    {
        $bare = 'https://api.enlivy.com/organizations/o/invoices';

        $this->assertSame($bare, $this->build('DELETE', $bare, []));
        $this->assertSame($bare, $this->build('GET', $bare, null));
    }

    public function testExistingQueryStringIsPreserved(): void
    {
        $url = $this->build('DELETE', 'https://api.enlivy.com/x?a=1', ['b' => 2]);

        $this->assertSame('https://api.enlivy.com/x?a=1&b=2', $url);
    }

    public function testIncludeTravelsOnTheQueryStringOfAWriteAndLeavesItsBody(): void
    {
        [$url, $body] = $this->moveInclude('https://api.enlivy.com/x', ['include' => ['lines', 'files'], 'name' => 'a']);

        $this->assertSame('https://api.enlivy.com/x?include=lines%2Cfiles', $url);
        $this->assertSame(['name' => 'a'], $body);
    }

    public function testIncludeLeavesAnUploadBesideItUntouched(): void
    {
        $file = new \CURLFile(__FILE__);
        [$url, $body] = $this->moveInclude('https://api.enlivy.com/x', ['include' => 'filings', 'file' => $file]);

        $this->assertSame('https://api.enlivy.com/x?include=filings', $url);
        $this->assertSame(['file' => $file], $body);
    }

    public function testAWriteWithoutAnIncludeKeepsItsUrl(): void
    {
        $bare = 'https://api.enlivy.com/x';

        $this->assertSame([$bare, ['name' => 'a']], $this->moveInclude($bare, ['name' => 'a']));
        $this->assertSame([$bare, ['name' => 'a']], $this->moveInclude($bare, ['include' => [], 'name' => 'a']));
    }

    /** @return array{string, array<int|string, mixed>} */
    private function moveInclude(string $url, array $params): array
    {
        $request = Payload::of('POST', $url, $params)->request([], 30);

        return [$request->url, $request->multipart ?? json_decode((string) $request->body, true)];
    }
}
