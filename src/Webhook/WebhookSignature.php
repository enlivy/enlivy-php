<?php

declare(strict_types=1);

namespace Enlivy\Webhook;

use Enlivy\Exception\InvalidArgumentException;
use Enlivy\Util\Text;

final class WebhookSignature
{
    /**
     * The older header. It signs the body alone, so it neither expires nor covers the overlap after a secret is rotated.
     */
    public const string HEADER_NAME = 'Signature';

    public const string ID_HEADER_NAME = 'webhook-id';

    public const string TIMESTAMP_HEADER_NAME = 'webhook-timestamp';

    public const string SIGNATURE_HEADER_NAME = 'webhook-signature';

    public const int DEFAULT_TOLERANCE = 300;

    private const string ENCODED_SECRET_PREFIX = 'whsec_';

    private const int SHORTEST_KEY_BYTES = 24;

    /**
     * Verifies the older `Signature` header, the hex HMAC-SHA256 of the raw body. Prefer `verifyHeaders()`.
     *
     * @param string $payload The raw request body (JSON)
     * @param string|null $signature The signature from the `Signature` header
     * @param string|null $secret The webhook signing secret
     *
     * @throws InvalidArgumentException If the signature is invalid or missing, or the secret is unusable
     */
    public static function verify(
        string $payload,
        ?string $signature,
        #[\SensitiveParameter] ?string $secret,
    ): bool {
        $secrets = self::usableSecrets($secret);

        if ($signature === null || $signature === '') {
            throw new InvalidArgumentException('Webhook signature is empty.');
        }

        if (! hash_equals(hash_hmac('sha256', $payload, $secrets[0]), $signature)) {
            throw new InvalidArgumentException('Webhook signature verification failed.');
        }

        return true;
    }

    /**
     * Verifies the `webhook-id`, `webhook-timestamp` and `webhook-signature` headers by the Standard Webhooks
     * specification. Give the previous secret beside the current one while a rotation is under way.
     *
     * @param string $payload The raw request body, as received
     * @param array<string, string|list<string>> $headers The request's headers, named in any letter case
     * @param string|list<string|null>|null $secrets A null or a blank entry of a list is one that is not set
     * @param int $tolerance The seconds a delivery's timestamp may be away from now, either way
     * @param int|null $now The current Unix time, for tests
     *
     * @throws InvalidArgumentException If no signature matches, a header is missing, the timestamp is outside the
     *     tolerance, or a secret is unusable
     */
    public static function verifyHeaders(
        string $payload,
        array $headers,
        #[\SensitiveParameter] string|array|null $secrets,
        int $tolerance = self::DEFAULT_TOLERANCE,
        ?int $now = null,
    ): bool {
        $secrets = self::usableSecrets($secrets);
        $id = self::header($headers, self::ID_HEADER_NAME);
        $timestamp = self::header($headers, self::TIMESTAMP_HEADER_NAME);
        $signatures = self::header($headers, self::SIGNATURE_HEADER_NAME);

        if (in_array(null, [$id, $timestamp, $signatures], true)) {
            throw new InvalidArgumentException('A webhook-id, webhook-timestamp or webhook-signature header is missing or empty.');
        }

        if (preg_match('/^\d{1,12}$/D', $timestamp) !== 1 || abs(($now ?? time()) - (int) $timestamp) > $tolerance) {
            throw new InvalidArgumentException('Webhook timestamp is outside the tolerance.');
        }

        foreach ($secrets as $secret) {
            $key = self::keyOf($secret);
            $expected = 'v1,' . base64_encode(hash_hmac('sha256', "{$id}.{$timestamp}.{$payload}", $key, true));

            foreach (explode(' ', $signatures) as $signature) {
                if (hash_equals($expected, $signature)) {
                    return true;
                }
            }
        }

        throw new InvalidArgumentException('Webhook signature verification failed.');
    }

    /**
     * In a list, a null or a blank text is a secret that is not set, as the previous one is most of the time.
     *
     * @param string|array<mixed>|null $secrets
     * @return non-empty-list<string>
     */
    private static function usableSecrets(#[\SensitiveParameter] string|array|null $secrets): array
    {
        $usable = [];

        foreach (is_array($secrets) ? $secrets : [$secrets] as $secret) {
            $isBlank = is_string($secret) && Text::isBlank($secret);

            if ($secret === null || $isBlank) {
                continue;
            }

            if (! is_string($secret)) {
                throw new InvalidArgumentException('A webhook signing secret is not a text.');
            }

            self::keyOf($secret);
            $usable[] = $secret;
        }

        if ($usable === []) {
            throw new InvalidArgumentException('No webhook signing secret was given, or it is empty.');
        }

        return $usable;
    }

    /** A `whsec_` secret is keyed by the bytes it encodes, an older one by its text. */
    private static function keyOf(#[\SensitiveParameter] string $secret): string
    {
        if (! str_starts_with($secret, self::ENCODED_SECRET_PREFIX)) {
            return $secret;
        }

        $key = base64_decode(substr($secret, strlen(self::ENCODED_SECRET_PREFIX)), true);

        if ($key === false || strlen($key) < self::SHORTEST_KEY_BYTES) {
            throw new InvalidArgumentException('A whsec_ webhook signing secret is incomplete: copy it whole, "whsec_" and then base64 of at least ' . self::SHORTEST_KEY_BYTES . ' bytes.');
        }

        return $key;
    }

    /** @param array<string, string|list<string>> $headers */
    private static function header(array $headers, string $name): ?string
    {
        foreach ($headers as $present => $value) {
            if (strcasecmp((string) $present, $name) === 0) {
                $value = is_array($value) ? ($value[0] ?? null) : $value;

                return is_scalar($value) && (string) $value !== '' ? (string) $value : null;
            }
        }

        return null;
    }
}
