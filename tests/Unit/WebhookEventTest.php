<?php

declare(strict_types=1);

namespace Enlivy\Tests\Unit;

use Enlivy\Exception\InvalidArgumentException;
use Enlivy\Webhook\WebhookEvent;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class WebhookEventTest extends TestCase
{
    public function testItReadsADeliveryAsItIsSent(): void
    {
        $event = WebhookEvent::fromPayload('{"id":"org_wh_ev_n_37fXvLq2ZkTn8RbYcW4sJdHaMpE","event_id":"evt_37fXvM1uGxPo5NtQeKr7CyBzVwA","event":"invoice.paid","api_version":"2026-12-30","occurred_at":"2026-12-30T10:30:00Z","data":{"id":"org_inv_1"}}');

        self::assertSame(
            ['org_wh_ev_n_37fXvLq2ZkTn8RbYcW4sJdHaMpE', 'evt_37fXvM1uGxPo5NtQeKr7CyBzVwA', 'invoice.paid', '2026-12-30', '2026-12-30T10:30:00Z', null],
            [$event->id, $event->eventId, $event->type, $event->apiVersion, $event->createdAt, $event->organizationId],
        );
        self::assertSame('org_inv_1', $event->data->id);
    }

    public function testADeliveryWithoutTheNewerFieldsIsStillRead(): void
    {
        $event = WebhookEvent::fromPayload('{"id":"org_wh_ev_n_37fXvLq2ZkTn8RbYcW4sJdHaMpE","event":"invoice.paid","occurred_at":"2026-12-30T10:30:00Z","organization_id":"org_1","data":{}}');

        self::assertSame([null, null, 'org_1'], [$event->eventId, $event->apiVersion, $event->organizationId]);
    }

    /** An empty text is a date to PHP: `new DateTimeImmutable('')` is now. */
    public function testWhatADeliveryDoesNotStateIsNull(): void
    {
        $event = WebhookEvent::fromPayload('{"id":"org_wh_ev_n_1","event":"invoice.paid"}');

        self::assertNull($event->eventId);
        self::assertNull($event->createdAt);
        self::assertSame('org_wh_ev_n_1', $event->eventId ?? $event->id);
    }

    public function testADeliveryToAnAppNamesItsInstallation(): void
    {
        $event = WebhookEvent::fromPayload('{"id":"org_wh_ev_n_37fXvLq2ZkTn8RbYcW4sJdHaMpE","event":"app.installed","organization_id":"org_1","installation_id":"org_appi_37fXvH7aEuQj1KfSgRd4YkCmXpB","data":{}}');

        self::assertSame('org_appi_37fXvH7aEuQj1KfSgRd4YkCmXpB', $event->installationId);
        self::assertNull(WebhookEvent::fromPayload('{"id":"a","event":"invoice.paid"}')->installationId);
    }

    public function testWhatAnAppsLifecycleDeliveryCarriesIsReadFromItsPayload(): void
    {
        $event = WebhookEvent::fromPayload('{"id":"org_wh_ev_n_37fXvLq2ZkTn8RbYcW4sJdHaMpE","event_id":"evt_37fXvM1uGxPo5NtQeKr7CyBzVwA","event":"app.removed","api_version":"2026-12-30","occurred_at":"2026-12-30T10:30:00Z","organization_id":"org_1","installation_id":"org_appi_1","installation":{"version":"enlivy.app-installation.v1","app_key":"acme","installation_id":"org_appi_1","status":"removed","granted_permissions":["invoices.view"],"connection":null},"data_deletion_requested":true}');

        self::assertSame(['app.removed', 'org_appi_1', []], [$event->type, $event->installationId, $event->data->toArray()]);
        self::assertSame(['invoices.view'], $event->payload['installation']['granted_permissions']);
        self::assertTrue($event->payload['data_deletion_requested']);
    }

    #[DataProvider('unreadableBodies')]
    public function testASignedBodyThatIsNoDeliveryIsRefusedWithTheLibrarysOwnException(string $body): void
    {
        $this->expectException(InvalidArgumentException::class);

        WebhookEvent::constructFrom($body, hash_hmac('sha256', $body, 'secret'), 'secret');
    }

    /** @return iterable<string, array{string}> */
    public static function unreadableBodies(): iterable
    {
        yield 'not JSON' => ['not json'];
        yield 'a number' => ['123'];
        yield 'a string' => ['"x"'];
        yield 'null' => ['null'];
        yield 'a list' => ['[{"id":"a","event":"b"}]'];
        yield 'an empty list' => ['[]'];
        yield 'invalid UTF-8' => ["{\"id\":\"a\",\"event\":\"\xff\"}"];
        yield 'no id' => ['{"event":"invoice.paid"}'];
        yield 'no event' => ['{"id":"a"}'];
        yield 'an id that is a number' => ['{"id":1,"event":"invoice.paid"}'];
        yield 'data that is text' => ['{"id":"a","event":"invoice.paid","data":"x"}'];
    }
}
