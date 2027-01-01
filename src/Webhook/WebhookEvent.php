<?php

declare(strict_types=1);

namespace Enlivy\Webhook;

use Enlivy\EnlivyObject;
use Enlivy\Exception\InvalidArgumentException;

final class WebhookEvent
{
    /** This delivery: the same when it is tried again. */
    public readonly string $id;

    /**
     * What happened: the same at every address told of it, so act on it once. Null on a delivery that names no event;
     * act once on its `$id` then.
     */
    public readonly ?string $eventId;

    public readonly string $type;

    /** When it happened; null on a delivery that does not say. */
    public readonly ?string $createdAt;

    public readonly EnlivyObject $data;
    public readonly ?string $organizationId;

    /** Set on a delivery to an App: the installation it is for. */
    public readonly ?string $installationId;

    /**
     * The delivery whole, for what has no property here, such as the `installation` of an App's `app.installed`.
     *
     * @var array<string, mixed>
     */
    public readonly array $payload;

    /** The version the body is written in, the one its destination keeps. */
    public readonly ?string $apiVersion;

    /**
     * @throws InvalidArgumentException If a field is not of its type
     */
    public function __construct(array $payload)
    {
        $this->payload = $payload;
        $this->id = self::text($payload, 'id') ?? '';
        $this->eventId = self::text($payload, 'event_id');
        $this->type = self::text($payload, 'event') ?? '';
        $this->createdAt = self::text($payload, 'occurred_at');
        $this->apiVersion = self::text($payload, 'api_version');
        $this->organizationId = self::text($payload, 'organization_id');
        $this->installationId = self::text($payload, 'installation_id');

        $data = $payload['data'] ?? [];

        if (!is_array($data)) {
            throw new InvalidArgumentException('The "data" of a webhook payload is not an object.');
        }

        $this->data = EnlivyObject::constructFrom($data);
    }

    /**
     * Parse a webhook payload from a raw JSON string, without verifying who sent it.
     *
     * @throws InvalidArgumentException If it is not the JSON object of a delivery, with its `id` and `event`
     */
    public static function fromPayload(string $jsonPayload): self
    {
        $data = json_decode($jsonPayload, true);

        $isList = is_array($data) && $data !== [] && array_is_list($data);

        if (!is_array($data) || $isList) {
            throw new InvalidArgumentException('The webhook payload is not a JSON object.');
        }

        $event = new self($data);

        if ($event->id === '' || $event->type === '') {
            throw new InvalidArgumentException('The webhook payload names no "id" or no "event".');
        }

        return $event;
    }

    /**
     * Verifies a request and parses it, in one step. It reads the Standard Webhooks headers, which every delivery
     * carries, so one receiver takes the deliveries of an organization's destination, of a secret being rotated and of
     * an App.
     *
     * @param string $payload The raw request body, as received
     * @param array<string, string|list<string>> $headers The request's headers, named in any letter case
     * @param string|list<string|null>|null $secrets The signing secret, or the current and the previous one, which may
     *     be null or blank while there is none
     * @param int $tolerance The seconds a delivery's timestamp may be away from now, either way
     * @param int|null $now The current Unix time, for tests
     *
     * @throws InvalidArgumentException If the request cannot be verified or read
     */
    public static function fromRequest(
        string $payload,
        array $headers,
        #[\SensitiveParameter] string|array|null $secrets,
        int $tolerance = WebhookSignature::DEFAULT_TOLERANCE,
        ?int $now = null,
    ): self {
        WebhookSignature::verifyHeaders($payload, $headers, $secrets, $tolerance, $now);

        return self::fromPayload($payload);
    }

    /**
     * Verifies the HMAC-SHA256 signature from the older `Signature` header,
     * then parses the payload into a WebhookEvent. Prefer `fromRequest()`.
     *
     * @param string $payload The raw request body (JSON)
     * @param string|null $signature The value of the `Signature` header
     * @param string|null $secret The webhook signing secret
     *
     * @throws InvalidArgumentException If signature verification fails or the payload cannot be read
     */
    public static function constructFrom(
        string $payload,
        ?string $signature,
        #[\SensitiveParameter] ?string $secret,
    ): self {
        WebhookSignature::verify($payload, $signature, $secret);

        return self::fromPayload($payload);
    }

    private static function text(array $payload, string $key): ?string
    {
        $value = $payload[$key] ?? null;

        if ($value !== null && !is_string($value)) {
            throw new InvalidArgumentException("The \"{$key}\" of a webhook payload is not a string.");
        }

        return $value;
    }
}
