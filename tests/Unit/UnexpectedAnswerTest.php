<?php

declare(strict_types=1);

namespace Enlivy\Tests\Unit;

use Enlivy\ApiResponse;
use Enlivy\EnlivyClient;
use Enlivy\EnlivyPortalClient;
use Enlivy\Exception\ApiException;
use Enlivy\Organization\Invoice;
use Enlivy\Tests\Mock\MockHttpClient;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class UnexpectedAnswerTest extends TestCase
{
    private MockHttpClient $http;

    private EnlivyClient $client;

    protected function setUp(): void
    {
        $this->http = new MockHttpClient();
        $this->client = new EnlivyClient(['api_key' => '1|test_token', 'organization_id' => 'org_1', 'http_client' => $this->http, 'max_retries' => 0]);
    }

    /** @param callable(EnlivyClient): mixed $call */
    #[DataProvider('wrongAnswers')]
    public function testAWrongAnswerIsAnErrorAndNeverAnEmptyRecordOrList(int $status, string $body, callable $call): void
    {
        $this->http->addRawResponse($status, $body);

        try {
            $call($this->client);
            self::fail('It was read as a success.');
        } catch (ApiException $e) {
            self::assertSame($status, $e->statusCode);
        }
    }

    /** @return iterable<string, array{int, string, callable(EnlivyClient): mixed}> */
    public static function wrongAnswers(): iterable
    {
        $calls = [
            'record' => static fn(EnlivyClient $c) => $c->invoices->retrieve('org_inv_1'),
            'list' => static fn(EnlivyClient $c) => $c->invoices->list(),
        ];

        foreach ($calls as $name => $call) {
            yield "{$name}: a redirect" => [302, '', $call];
            yield "{$name}: a permanent redirect with a body" => [301, '{"data":{"id":"org_inv_1"}}', $call];
            yield "{$name}: a page" => [200, '<html>Sign in</html>', $call];
            yield "{$name}: nothing" => [200, '', $call];
            yield "{$name}: null" => [200, 'null', $call];
            yield "{$name}: invalid UTF-8" => [200, "{\"data\":\"\xff\"}", $call];
            yield "{$name}: an error with a success status" => [200, '{"error":{"code":"record_changed","message":"x"}}', $call];
            yield "{$name}: a scalar where records belong" => [200, '{"data":"ok"}', $call];
        }

        yield 'record: an id that is a number' => [200, '{"data":{"id":5}}', $calls['record']];
        yield 'list: no list' => [200, '{"message":"ok"}', $calls['list']];
        yield 'list: a row that is text' => [200, '{"data":["ok"]}', $calls['list']];
        yield 'list: a row whose id is a number' => [200, '{"data":[{"id":5}]}', $calls['list']];
        yield 'an error whose message is no text' => [422, '{"message":["a","b"]}', $calls['record']];
    }

    public function testAnAnswerWithNoContentIsStillASuccess(): void
    {
        $this->http->addRawResponse(204, '')->addRawResponse(204, '');

        self::assertInstanceOf(Invoice::class, $this->client->invoices->update('org_inv_1', []));
        self::assertSame([], $this->client->invoices->delete('org_inv_1')->toArray());
    }

    public function testAnAnswerThatHoldsTheRecordBesideAnErrorIsRead(): void
    {
        $this->http->addResponse(200, ['data' => ['id' => 'org_inv_1'], 'error' => ['code' => 'charge_failed']]);

        self::assertSame('org_inv_1', $this->client->invoices->retrieve('org_inv_1')->id);
    }

    public function testAnEmailPreviewIsThePageItIsAnsweredAs(): void
    {
        $this->http->addRawResponse(200, '<!DOCTYPE html><html>Invoice</html>', ['Content-Type' => 'text/html; charset=UTF-8']);

        $preview = $this->client->emailPreviews->retrieve('invoice_reminder');

        self::assertSame('<!DOCTYPE html><html>Invoice</html>', $preview->html);
        self::assertSame($preview->html, $preview->lastResponse()?->body);
        self::assertSame('text/html; charset=UTF-8', $preview->lastResponse()?->getHeader('content-type'));
        self::assertStringEndsWith('/organizations/org_1/email-preview/invoice_reminder', $this->http->getLastRequest()['url']);
    }

    public function testARefusedEmailPreviewIsAnError(): void
    {
        $this->http->addResponse(422, ['message' => 'No such email.']);

        $this->expectException(\Enlivy\Exception\ValidationException::class);

        $this->client->emailPreviews->retrieve('other');
    }

    public function testAnEmailPreviewRefreshesTheTokenOnce(): void
    {
        $client = new EnlivyClient(['access_token' => 'eat_1', 'refresh_token' => 'ert_1', 'client_id' => 'oac_1', 'client_secret' => 'secret', 'organization_id' => 'org_1', 'http_client' => $this->http]);

        $this->http->addRawResponse(401, '<p>no</p>')->addResponse(200, ['access_token' => 'eat_2'])->addRawResponse(200, '<p>Invoice</p>');
        self::assertSame('<p>Invoice</p>', $client->emailPreviews->retrieve('invoice_reminder')->html);
        self::assertSame('Bearer eat_2', $this->http->getLastRequest()['headers']['Authorization']);

        $this->http->reset();
        $this->http->addRawResponse(401, '<p>no</p>')->addResponse(200, ['access_token' => 'eat_3'])->addRawResponse(401, '<p>no</p>');

        try {
            $client->emailPreviews->retrieve('invoice_reminder');
            self::fail('A refused page was read as the preview.');
        } catch (\Enlivy\Exception\AuthenticationException) {
            self::assertSame(3, $this->http->getRequestCount());
        }
    }

    public function testASettingsPlainValueIsRead(): void
    {
        $this->http->addResponse(200, ['data' => 'dark']);

        self::assertSame('dark', $this->client->settings->retrieveForUser('user_1', 'theme')->data);
    }

    public function testOnlyAStatusOfSuccessIsASuccess(): void
    {
        foreach ([0, 100, 199, 300] as $status) {
            foreach ([fn() => $this->client->invoices->retrieve('org_inv_1'), fn() => $this->client->invoices->download('org_inv_1')] as $call) {
                $this->http->addRawResponse($status, '{"data":{"id":"org_inv_1"}}');

                try {
                    $call();
                    self::fail("{$status} was read as a success.");
                } catch (ApiException $e) {
                    self::assertSame($status, $e->statusCode);
                }
            }
        }
    }

    public function testACallThatAnswersNothingNeedsNoAnswer(): void
    {
        $portal = new EnlivyPortalClient(['portal_token' => 'a', 'organization_id' => 'org_1', 'http_client' => $this->http]);

        foreach ([$this->client, $portal] as $client) {
            $this->http->addRawResponse(204, '');
            $client->helpdeskConversations->typing('org_hdconv_1', ['is_typing' => true]);
            self::assertStringEndsWith('/helpdesk/conversations/org_hdconv_1/typing', $this->http->getLastRequest()['url']);
        }
    }

    public function testAHeaderWithNoValueIsNull(): void
    {
        $answer = ApiResponse::fromRaw(200, ['X-A' => [], 'X-B' => ['b', 'c']], '{}');

        self::assertSame([null, 'b'], [$answer->getHeader('x-a'), $answer->getHeader('x-b')]);
    }

    public function testARecordIsReadThoughItsAnswerIsNamedAsAFile(): void
    {
        $named = ['Content-Disposition' => 'inline; filename=a.json'];
        $record = '{"data":{"id":"org_inv_1"}}';
        $this->http->addRawResponse(200, $record, $named)->addRawResponse(200, '{"data":[{"id":"org_inv_1"}]}', $named)->addRawResponse(200, $record, $named);

        self::assertSame('org_inv_1', $this->client->invoices->retrieve('org_inv_1')->id);
        self::assertSame('org_inv_1', $this->client->invoices->list()->first()?->id);
        self::assertSame('org_inv_1', $this->client->rawRequest('GET', '/x')->json['data']['id'] ?? null);
    }

    public function testATokenIsReadThoughItsAnswerIsNamedAsAFile(): void
    {
        $client = new EnlivyClient(['access_token' => 'eat_1', 'refresh_token' => 'ert_1', 'client_id' => 'a', 'client_secret' => 'b', 'organization_id' => 'org_1', 'http_client' => $this->http]);
        $this->http->addResponse(401, [])->addRawResponse(200, '{"access_token":"eat_2"}', ['Content-Disposition' => 'attachment'])->addResponse(200, ['data' => []]);

        $client->invoices->list();

        self::assertSame('Bearer eat_2', $this->http->getLastRequest()['headers']['Authorization']);
    }
}
