<?php

declare(strict_types=1);

namespace Enlivy\Tests\Unit;

use Enlivy\EnlivyClient;
use Enlivy\Enums\BillingSchedule\MigrationBlockers;
use Enlivy\Exception\ApiException;
use Enlivy\Organization\BillingSchedule;
use Enlivy\Tests\Mock\MockHttpClient;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class BillingScheduleMigrationTest extends TestCase
{
    private const array PARAMS = ['organization_user_payment_method_id' => 'org_user_pm_1'];

    private MockHttpClient $httpClient;
    private EnlivyClient $client;

    protected function setUp(): void
    {
        $this->httpClient = new MockHttpClient();
        $this->client = new EnlivyClient([
            'api_key' => '1|test_token',
            'organization_id' => 'org_default',
            'http_client' => $this->httpClient,
        ]);
    }

    public function testPreviewMigrateAnswersWhatStandsInTheWay(): void
    {
        $this->httpClient->addResponse(200, ['data' => [
            'payment_provider' => 'stripe',
            'next_payment_create_at' => '2027-01-15T10:00:00+00:00',
            'next_payment_total' => 60.5,
            'last_payment_total' => 60.5,
            'currency' => 'EUR',
            'blockers' => ['period_ending_soon'],
        ]]);

        $preview = $this->client->billingSchedules->previewMigrate('org_bs_1', self::PARAMS);

        $this->assertSame('stripe', $preview->payment_provider);
        $this->assertSame('EUR', $preview->currency);
        $this->assertSame([MigrationBlockers::PERIOD_ENDING_SOON->value], $preview->blockers);
        $request = $this->httpClient->getLastRequest();
        $this->assertSame('POST', $request['method']);
        $this->assertStringEndsWith('/organizations/org_default/billing-schedules/org_bs_1/preview-migrate', $request['url']);
        $this->assertSame(self::PARAMS, $request['params']);
    }

    public function testMigrateAnswersTheSchedule(): void
    {
        $this->httpClient->addResponse(200, ['data' => ['id' => 'org_bs_1', 'management_type' => 'app_managed']]);

        $schedule = $this->client->billingSchedules->migrate('org_bs_1', self::PARAMS);

        $this->assertInstanceOf(BillingSchedule::class, $schedule);
        $this->assertSame('app_managed', $schedule->management_type);
        $request = $this->httpClient->getLastRequest();
        $this->assertSame('POST', $request['method']);
        $this->assertStringEndsWith('/organizations/org_default/billing-schedules/org_bs_1/migrate', $request['url']);
        $this->assertSame(self::PARAMS, $request['params']);
    }

    public function testARefusedMigrationNamesItsBlockers(): void
    {
        $this->httpClient->addResponse(409, [
            'message' => 'The schedule cannot be migrated.',
            'error' => [
                'code' => 'billing_schedule_migration_refused',
                'payment_provider' => 'stripe',
                'blockers' => ['last_payment_unpaid', 'total_differs'],
            ],
        ]);

        try {
            $this->client->billingSchedules->migrate('org_bs_1', self::PARAMS);
            $this->fail('A refused migration throws.');
        } catch (ApiException $exception) {
            $this->assertSame('billing_schedule_migration_refused', $exception->getRefusalCode());
            $this->assertSame(
                ['payment_provider' => 'stripe', 'blockers' => ['last_payment_unpaid', 'total_differs']],
                $exception->getFacts(),
            );
            $this->assertFalse($exception->isConflict());
        }
    }

    /** @return iterable<string, array{string, array}> */
    public static function lifecycleActions(): iterable
    {
        yield 'pause' => ['pause', []];
        yield 'resume' => ['resume', []];
        yield 'cancel' => ['cancel', ['reason' => 'No longer needed']];
    }

    #[DataProvider('lifecycleActions')]
    public function testPauseResumeAndCancelAnswerTheSchedule(string $action, array $params): void
    {
        $this->httpClient->addResponse(200, ['data' => ['id' => 'org_bs_1']]);

        $this->assertInstanceOf(BillingSchedule::class, $this->client->billingSchedules->{$action}('org_bs_1', $params));

        $request = $this->httpClient->getLastRequest();
        $this->assertSame('POST', $request['method']);
        $this->assertStringEndsWith("/organizations/org_default/billing-schedules/org_bs_1/{$action}", $request['url']);
        $this->assertSame($params, $request['params'] ?? []);
    }

    #[DataProvider('lifecycleActions')]
    public function testAScheduleAProviderChargesRefusesPauseResumeAndCancel(string $action, array $params): void
    {
        $this->httpClient->addResponse(409, [
            'message' => 'Stripe charges this schedule.',
            'error' => ['code' => 'billing_schedule_managed_by_provider', 'payment_provider' => 'stripe'],
        ]);

        try {
            $this->client->billingSchedules->{$action}('org_bs_1', $params);
            $this->fail('A schedule a provider charges refuses the action.');
        } catch (ApiException $exception) {
            $this->assertSame('billing_schedule_managed_by_provider', $exception->getRefusalCode());
            $this->assertSame(['payment_provider' => 'stripe'], $exception->getFacts());
        }
    }
}
