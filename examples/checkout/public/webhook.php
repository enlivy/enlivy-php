<?php

declare(strict_types=1);

require __DIR__ . '/../../../vendor/autoload.php';

use Enlivy\Enums\EventDelivery\TriggerEvent;
use Enlivy\Exception\InvalidArgumentException;
use Enlivy\Webhook\WebhookEvent;

$secret = getenv('ENLIVY_WEBHOOK_SECRET') ?: '';
$previousSecret = getenv('ENLIVY_WEBHOOK_PREVIOUS_SECRET') ?: null; // while a secret is rotated

if ($secret === '') {
    http_response_code(500);
    exit('Set ENLIVY_WEBHOOK_SECRET to the event destination\'s signing secret.');
}

try {
    $event = WebhookEvent::fromRequest(
        (string) file_get_contents('php://input'),
        getallheaders(),
        [$secret, $previousSecret],
    );
} catch (InvalidArgumentException) {
    http_response_code(400);
    exit;
}

match (TriggerEvent::tryFrom($event->type)) {
    TriggerEvent::CHECKOUT_SESSION_COMPLETED => fulfill($event->data['client_reference_id'], (string) $event->data['id']),
    TriggerEvent::CHECKOUT_SESSION_EXPIRED => release($event->data['client_reference_id']),
    default => null,
};

http_response_code(204);

/**
 * Completion is reported once, but a delivery can still be retried: act once per `$event->eventId ?? $event->id`, or as here
 * once per session id. This is where a host marks its pending order paid and grants access.
 */
function fulfill(?string $orderId, string $sessionId): void
{
    error_log("checkout_session.completed {$sessionId} for order {$orderId}");
}

function release(?string $orderId): void
{
    error_log("checkout_session.expired for order {$orderId}");
}
