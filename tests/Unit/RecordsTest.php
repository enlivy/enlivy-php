<?php

declare(strict_types=1);

namespace Enlivy\Tests\Unit;

use Enlivy\AppRegistrationRequest;
use Enlivy\Collection;
use Enlivy\Organization\AppInstallation;
use Enlivy\Organization\AppInstallRequest;
use Enlivy\Organization\BillingPackageSubscriptionTerm;
use Enlivy\Organization\UserRoleAbility;
use Enlivy\Tools\RecordsWriter;
use Enlivy\UserApp;
use Enlivy\UserAppRevision;
use PHPUnit\Framework\TestCase;

/** Holds the properties each record states to the fields and the includes the API answers. */
final class RecordsTest extends TestCase
{
    /** The classes of records the contract does not state, and why. */
    private const array NOT_IN_THE_CONTRACT = [
        AppRegistrationRequest::class => 'building an App is not promised yet',
        UserApp::class => 'building an App is not promised yet',
        UserAppRevision::class => 'building an App is not promised yet',
        AppInstallation::class => 'building an App is not promised yet',
        AppInstallRequest::class => 'building an App is not promised yet',
        BillingPackageSubscriptionTerm::class => 'it comes inside a billing package alone, under the name of its list',
        UserRoleAbility::class => 'its calls answer a text or a status',
    ];

    private static RecordsWriter $writer;

    public static function setUpBeforeClass(): void
    {
        $contract = (string) file_get_contents(dirname(__DIR__) . '/Fixtures/contract.json');
        self::$writer = new RecordsWriter(json_decode($contract, true, flags: JSON_THROW_ON_ERROR));
    }

    public function testEveryIncludeIsAsTheToolWritesIt(): void
    {
        self::assertSame([], array_keys(self::$writer->changes()), 'Run composer fields');
    }

    public function testARecordStatesWhatTheApiAnswersAndNothingElse(): void
    {
        $wrong = [];
        $unknown = [];

        foreach (self::$writer->classes() as $class) {
            $held = self::$writer->held($class);
            $stated = array_keys(self::$writer->stated($class));

            if ($held === null) {
                $unknown[] = $class;

                continue;
            }

            foreach (array_filter(['does not state' => array_diff(array_keys($held), $stated), 'states, and the API does not answer,' => array_diff($stated, array_keys($held))]) as $difference => $names) {
                $wrong[] = "{$class} {$difference} " . implode(', ', $names);
            }
        }

        self::assertSame([], $wrong);
        self::assertEqualsCanonicalizing(array_keys(self::NOT_IN_THE_CONTRACT), $unknown);
    }

    public function testAPropertySaysNullWhereTheApiMayAnswerNone(): void
    {
        $wrong = [];
        $fields = 0;

        foreach (self::$writer->classes() as $class) {
            $held = array_keys((array) self::$writer->held($class), 'field', true);
            $nullable = self::$writer->nullable($class);

            foreach (array_intersect_key(self::$writer->stated($class), array_flip($held)) as $name => $type) {
                $fields++;

                if ($type !== 'mixed' && str_ends_with($type, '|null') !== in_array($name, $nullable, true)) {
                    $wrong[] = "{$class} {$name} {$type}";
                }
            }
        }

        self::assertSame([], $wrong);
        self::assertGreaterThan(1500, $fields);
    }

    public function testARevisionStatesTheApiVersionItsWebhooksAreWrittenIn(): void
    {
        self::assertSame('string|null', self::$writer->stated(UserAppRevision::class)['api_version'] ?? null);
    }

    public function testAnIncludeHoldsItsRecordUnderData(): void
    {
        $stated = self::$writer->stated(\Enlivy\Organization\Invoice::class);

        self::assertSame('(EnlivyObject&object{data: mixed})|null', $stated['receiver_user']);
        self::assertStringStartsWith('(EnlivyObject&object{currency: mixed, total: mixed,', $stated['settlement']);
        self::assertSame(['data', 'meta'], array_keys(self::$writer->stated(Collection::class)));
    }
}
