<?php

declare(strict_types=1);

namespace Enlivy\Tests\Unit;

use Enlivy\Exception\InvalidArgumentException;
use Enlivy\Webhook\WebhookEvent;
use Enlivy\Webhook\WebhookSignature;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Every signature here was computed outside this library, from the published format. */
final class WebhookRequestTest extends TestCase
{
    private const string ID = 'org_wh_ev_n_37fXvLq2ZkTn8RbYcW4sJdHaMpE';

    private const int SENT_AT = 1798626600;

    private const string CURRENT = 'whsec_AQIDBAUGBwgJCgsMDQ4PEBESExQVFhcYGRobHB0eHyA=';

    private const string PREVIOUS = 'whsec_ISIjJCUmJygpKissLS4vMDEyMzQ1Njc4OTo7PD0+P0A=';

    private const string OLDER = 'q3Zt-8Lw_older-secret-kept-as-its-text-0042';

    private const string BY_CURRENT = 'v1,Gj5RoKs+PMskFX/pBAsx7+p6sevXszBRXCd9Q8LH/U0=';

    private const string BY_PREVIOUS = 'v1,phmKt0/aikp0wDNI+mp6qgp0fitSWncR+OjnEUgKhj0=';

    private const string BY_OLDER = 'v1,UDxn71hTZJ9gCfVCpMasV2peDg1QBTwmvY5ZgPpXOmo=';

    private const string BODY = '{"id":"org_wh_ev_n_37fXvLq2ZkTn8RbYcW4sJdHaMpE","event_id":"evt_37fXvM1uGxPo5NtQeKr7CyBzVwA","event":"invoice.paid","api_version":"2026-12-30","occurred_at":"2026-12-30T10:30:00Z","data":{"id":"org_inv_37fXvKc9DhSm3LfUaTg6XiEjWoB","total":1190}}';

    private const string APP_BODY = '{"id":"org_wh_ev_n_37fXvLq2ZkTn8RbYcW4sJdHaMpE","event_id":"evt_37fXvM1uGxPo5NtQeKr7CyBzVwA","event":"app.installed","api_version":"2026-12-30","occurred_at":"2026-12-30T10:30:00Z","organization_id":"org_37fXvJ8bFvRk2MgThSe5ZlDnYqC","installation_id":"org_appi_37fXvH7aEuQj1KfSgRd4YkCmXpB","data":{}}';

    private const string APP_BY_CURRENT = 'v1,C/+vrKwNbOjZrXuy6vTL0a0MdcAWw83AAdpBCXqvmMY=';

    private const string LEGACY_BY_OLDER = '12503c339a868e8c908cd26338818d5f24a9dc5f21f3d0e590561cd60b9c882e';

    private const string LEGACY_BY_CURRENT = 'f91eb9c7a9e022da0e44eaec660088c4cd0a9aac03a66fe19bdd2a3a9a146dfe';

    /** @return array<string, string> */
    private static function headers(string $signature, string $id = self::ID, int|string $timestamp = self::SENT_AT): array
    {
        return ['webhook-id' => $id, 'webhook-timestamp' => (string) $timestamp, 'webhook-signature' => $signature];
    }

    public function testTheSpecificationsOwnVectorVerifies(): void
    {
        self::assertTrue(WebhookSignature::verifyHeaders(
            '{"test": 2432232314}',
            self::headers('v1,g0hM9SsE+OTPJTGt/tmIKtSyZlE3uFJELVlNIOLJ1OE=', 'msg_p5jXN8AQM9LWM0D4loKWxJek', 1614265330),
            'whsec_MfKQ9r8GKYqrTwjUPD8ILPZIo2LaLaSw',
            now: 1614265330,
        ));
    }

    /** @param array<string, string|list<string>> $headers */
    #[DataProvider('verifiableRequests')]
    public function testOneReceiverReadsEveryDelivery(string $body, array $headers, string|array $secrets, string $type): void
    {
        $event = WebhookEvent::fromRequest($body, $headers, $secrets, now: self::SENT_AT + 12);

        self::assertSame([self::ID, $type], [$event->id, $event->type]);
    }

    /** @return iterable<string, array{string, array<string, string|list<string>>, string|list<string|null>, string}> */
    public static function verifiableRequests(): iterable
    {
        yield 'a whsec_ secret, keyed by its bytes' => [self::BODY, self::headers(self::BY_CURRENT), self::CURRENT, 'invoice.paid'];
        yield 'an older secret, keyed by its text' => [self::BODY, self::headers(self::BY_OLDER), self::OLDER, 'invoice.paid'];
        yield 'both signatures of an overlap, the receiver holding the previous secret' => [self::BODY, self::headers(self::BY_CURRENT . ' ' . self::BY_PREVIOUS), self::PREVIOUS, 'invoice.paid'];
        yield 'two secrets, the previous one signing' => [self::BODY, self::headers(self::BY_PREVIOUS), [self::CURRENT, self::PREVIOUS], 'invoice.paid'];
        yield 'no previous secret yet' => [self::BODY, self::headers(self::BY_CURRENT), [self::CURRENT, null], 'invoice.paid'];
        yield 'a signature of a later scheme beside it' => [self::BODY, self::headers('v1a,AAAA ' . self::BY_CURRENT), self::CURRENT, 'invoice.paid'];
        yield 'header names in another case, values in lists' => [self::BODY, ['Webhook-Id' => [self::ID], 'WEBHOOK-TIMESTAMP' => ['1798626600'], 'Webhook-Signature' => [self::BY_CURRENT]], self::CURRENT, 'invoice.paid'];
        yield 'an App delivery, with no Signature header' => [self::APP_BODY, self::headers(self::APP_BY_CURRENT) + ['Enlivy-Event' => 'app.installed'], self::CURRENT, 'app.installed'];
        yield 'an empty previous secret' => [self::BODY, self::headers(self::BY_CURRENT), [self::CURRENT, ''], 'invoice.paid'];
        yield 'a previous secret of a space' => [self::BODY, self::headers(self::BY_CURRENT), [' ', self::CURRENT], 'invoice.paid'];
        yield 'a previous secret of a no-break space' => [self::BODY, self::headers(self::BY_CURRENT), ["\u{A0}", self::CURRENT], 'invoice.paid'];
        yield 'an empty current secret' => [self::BODY, self::headers(self::BY_PREVIOUS), ['', self::PREVIOUS], 'invoice.paid'];
        yield 'the older header beside them, unread' => [self::BODY, self::headers(self::BY_CURRENT) + ['Signature' => 'x'], self::CURRENT, 'invoice.paid'];
    }

    /** @param array<string, string> $headers */
    #[DataProvider('refusedRequests')]
    public function testWhatCannotBeVerifiedIsRefused(string $body, array $headers, string|array $secrets, string $reason): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage($reason);

        WebhookEvent::fromRequest($body, $headers, $secrets, now: self::SENT_AT);
    }

    /** @return iterable<string, array{string, array<string, string>, string|list<string|null>, string}> */
    public static function refusedRequests(): iterable
    {
        yield 'a tampered body' => [str_replace('1190', '1', self::BODY), self::headers(self::BY_CURRENT), self::CURRENT, 'verification failed'];
        yield 'a tampered id' => [self::BODY, self::headers(self::BY_CURRENT, self::ID . 'x'), self::CURRENT, 'verification failed'];
        yield 'a tampered timestamp' => [self::BODY, self::headers(self::BY_CURRENT, timestamp: self::SENT_AT + 1), self::CURRENT, 'verification failed'];
        yield 'another secret' => [self::BODY, self::headers(self::BY_CURRENT), self::PREVIOUS, 'verification failed'];
        yield 'a timestamp that is no number' => [self::BODY, self::headers(self::BY_CURRENT, timestamp: '1798626600.0'), self::CURRENT, 'timestamp'];
        yield 'a header missing, the older one beside it' => [self::BODY, ['webhook-signature' => self::BY_CURRENT, 'Signature' => self::LEGACY_BY_CURRENT], self::CURRENT, 'missing'];
        yield 'a wrong signature, the older one beside it' => [self::BODY, self::headers(self::BY_PREVIOUS) + ['Signature' => self::LEGACY_BY_CURRENT], self::CURRENT, 'verification failed'];
        yield 'no signature at all' => [self::BODY, ['Content-Type' => 'application/json'], self::CURRENT, 'missing'];
        yield 'a captured delivery sent again without its three headers' => [self::BODY, ['Signature' => self::LEGACY_BY_CURRENT], self::CURRENT, 'missing'];
        yield 'the same with an older secret' => [self::BODY, ['signature' => self::LEGACY_BY_OLDER], self::OLDER, 'missing'];
        yield 'the same with the three sent empty' => [self::BODY, ['Signature' => self::LEGACY_BY_CURRENT] + self::headers('', '', ''), self::CURRENT, 'missing'];
        yield 'no id' => [self::BODY, array_diff_key(self::headers(self::BY_CURRENT), ['webhook-id' => 1]), self::CURRENT, 'missing'];
        yield 'no timestamp' => [self::BODY, array_diff_key(self::headers(self::BY_CURRENT), ['webhook-timestamp' => 1]), self::CURRENT, 'missing'];
        yield 'no secret' => [self::BODY, self::headers(self::BY_CURRENT), [null], 'No webhook signing secret'];
        yield 'an empty list' => [self::BODY, self::headers(self::BY_CURRENT), [], 'No webhook signing secret'];
        yield 'a list of secrets not set' => [self::BODY, self::headers(self::BY_CURRENT), ['', null], 'No webhook signing secret'];
        yield 'a secret that is no text beside a good one' => [self::BODY, self::headers(self::BY_CURRENT), [self::CURRENT, 5], 'not a text'];
        yield 'a whsec_ secret cut short beside a good one' => [self::BODY, self::headers(self::BY_CURRENT), [self::CURRENT, 'whsec_AQIDBAUG'], 'incomplete'];
        yield 'a whsec_ secret that encodes nothing' => [self::BODY, self::headers(self::BY_CURRENT), 'whsec_', 'incomplete'];
        yield 'a whsec_ secret cut short' => [self::BODY, self::headers(self::BY_CURRENT), 'whsec_AQIDBAUG', 'incomplete'];
    }

    public function testATimestampIsHeldToTheToleranceEitherWay(): void
    {
        $verifyAt = static fn(int $now, int $tolerance = WebhookSignature::DEFAULT_TOLERANCE): bool => WebhookSignature::verifyHeaders(
            self::BODY,
            self::headers(self::BY_CURRENT),
            self::CURRENT,
            $tolerance,
            $now,
        );

        self::assertTrue($verifyAt(self::SENT_AT + 300));
        self::assertTrue($verifyAt(self::SENT_AT - 300));
        self::assertTrue($verifyAt(self::SENT_AT + 900, 900));

        foreach ([self::SENT_AT + 301, self::SENT_AT - 301] as $now) {
            try {
                $verifyAt($now);
                self::fail('A timestamp outside the tolerance verified.');
            } catch (InvalidArgumentException $e) {
                self::assertStringContainsString('tolerance', $e->getMessage());
            }
        }
    }

    public function testTheToleranceIsMeasuredFromTheClockByDefault(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('tolerance');

        WebhookSignature::verifyHeaders(
            '{"test": 2432232314}',
            self::headers('v1,g0hM9SsE+OTPJTGt/tmIKtSyZlE3uFJELVlNIOLJ1OE=', 'msg_p5jXN8AQM9LWM0D4loKWxJek', 1614265330),
            'whsec_MfKQ9r8GKYqrTwjUPD8ILPZIo2LaLaSw',
        );
    }
}
