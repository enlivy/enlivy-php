<?php

declare(strict_types=1);

namespace Enlivy\Tests\Unit;

use Enlivy\Exception\InvalidArgumentException;
use Enlivy\Webhook\WebhookEvent;
use Enlivy\Webhook\WebhookSignature;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class WebhookSignatureTest extends TestCase
{
    private const string SECRET = 'whsec_AQIDBAUGBwgJCgsMDQ4PEBESExQVFhcYGRobHB0eHyA=';

    public function testValidSignatureReturnsTrue(): void
    {
        $payload = '{"id":"evt_xxx","type":"invoice.created"}';
        $signature = hash_hmac('sha256', $payload, self::SECRET);

        $result = WebhookSignature::verify($payload, $signature, self::SECRET);

        $this->assertTrue($result);
    }

    public function testInvalidSignatureThrowsException(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('verification failed');

        $payload = '{"id":"evt_xxx"}';

        WebhookSignature::verify($payload, 'invalid_signature', self::SECRET);
    }

    public function testEmptySignatureThrowsException(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('empty');

        WebhookSignature::verify('{}', '', self::SECRET);
    }

    public function testWrongSecretFails(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('verification failed');

        $payload = '{"id":"evt_xxx"}';
        $signature = hash_hmac('sha256', $payload, self::SECRET);

        WebhookSignature::verify($payload, $signature, 'wrong_secret');
    }

    public function testTamperedPayloadFails(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('verification failed');

        $payload = '{"id":"evt_xxx"}';
        $signature = hash_hmac('sha256', $payload, self::SECRET);

        WebhookSignature::verify('{"id":"evt_tampered"}', $signature, self::SECRET);
    }

    public function testHeaderNameConstant(): void
    {
        $this->assertSame('Signature', WebhookSignature::HEADER_NAME);
    }

    #[DataProvider('unusableSecrets')]
    public function testAForgedBodySignedWithAnUnusableSecretIsRefusedOnEveryPath(?string $secret): void
    {
        $payload = '{"id":"a","event":"invoice.paid"}';
        $now = 1798626600;
        $forged = hash_hmac('sha256', $payload, (string) $secret);
        $headers = ['webhook-id' => 'a', 'webhook-timestamp' => (string) $now, 'webhook-signature' => implode(' ', array_map(
            static fn(string $key): string => 'v1,' . base64_encode(hash_hmac('sha256', "a.{$now}.{$payload}", $key, true)),
            [(string) $secret, (string) base64_decode(substr((string) $secret, 6))],
        ))];

        foreach ([
            static fn() => WebhookSignature::verify($payload, $forged, $secret),
            static fn() => WebhookEvent::constructFrom($payload, $forged, $secret),
            static fn() => WebhookSignature::verifyHeaders($payload, $headers, $secret, now: $now),
            static fn() => WebhookEvent::fromRequest($payload, $headers, $secret, now: $now),
            static fn() => WebhookEvent::fromRequest($payload, $headers, [$secret, null], now: $now),
        ] as $verify) {
            try {
                $verify();
                $this->fail('A secret that is none verified a forged body.');
            } catch (InvalidArgumentException $e) {
                $this->assertStringContainsString('secret', $e->getMessage());
            }
        }
    }

    /** @return iterable<string, array{?string}> */
    public static function unusableSecrets(): iterable
    {
        yield 'null' => [null];
        yield 'empty' => [''];
        yield 'a space' => [' '];
        yield 'a line feed' => ["\n"];
        yield 'a no-break space' => ["\u{A0}"];
        yield 'a zero width space' => ["\u{200B}"];
        yield 'the prefix alone' => ['whsec_'];
        yield 'one cut short' => ['whsec_AQIDBAUG'];
        yield 'one a byte too short' => ['whsec_AQIDBAUGBwgJCgsMDQ4PEBESExQVFhc='];
        yield 'one that is no base64' => ['whsec_AQIDBAUGBwgJCgsMDQ4PEBESExQVFhcYGRobHB0eHyA!'];
    }

    public function testAnUnusableSecretBesideAGoodOneVerifiesNothing(): void
    {
        $payload = '{"id":"a","event":"invoice.paid"}';
        $headers = ['webhook-id' => 'a', 'webhook-timestamp' => '1798626600', 'webhook-signature' => 'v1,' . base64_encode(hash_hmac('sha256', "a.1798626600.{$payload}", "\u{200B}", true))];

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('verification failed');

        WebhookSignature::verifyHeaders($payload, $headers, [self::SECRET, "\u{200B}"], now: 1798626600);
    }

    public function testAnInventedSecretIsRefusedWithTheShapeOfARealOne(): void
    {
        try {
            WebhookSignature::verify('{}', 'a', 'whsec_test');
            $this->fail('It was taken.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('"whsec_" and then base64 of at least 24 bytes', $e->getMessage());
            $this->assertStringNotContainsString('test', $e->getMessage());
        }
    }

    public function testAMissingSignatureHeaderIsRefused(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('empty');

        WebhookSignature::verify('{}', null, self::SECRET);
    }
}
