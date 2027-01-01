<?php

declare(strict_types=1);

namespace Enlivy\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Holds tests/Fixtures/contract.json to what the API does and its published document leaves out. */
final class ContractTest extends TestCase
{
    private const string PORTAL = '/user-client-portal/organizations/{organization}/';

    /** @var array<string, array<string, mixed>> */
    private static array $operations;

    public static function setUpBeforeClass(): void
    {
        $contract = (string) file_get_contents(dirname(__DIR__) . '/Fixtures/contract.json');
        self::$operations = json_decode($contract, true, flags: JSON_THROW_ON_ERROR)['operations'];
    }

    /** Sent without its `id`, a stored row of these lists is added a second time. */
    public function testEveryListOfRowsOfAnUpdateSaysWhatBecomesOfTheStoredOnes(): void
    {
        $wrong = [];
        $lists = 0;

        foreach (preg_grep('/^(PUT|PATCH) /', array_keys(self::$operations)) as $operation) {
            foreach ($this->rowsOf(self::$operations[$operation]['body'] ?? []) as $name => $list) {
                $lists++;
                $named = array_intersect(['id', '_deleted'], array_keys($list['items']['properties']));
                $expected = ['changed' => ['id', '_deleted'], 'kept' => ['id', '_deleted']][$list['rows'] ?? ''] ?? [];

                if (!isset($list['rows']) || array_diff($expected, $named) !== []) {
                    $wrong[] = "{$operation} {$name}";
                }
            }
        }

        self::assertSame([], $wrong);
        self::assertGreaterThan(40, $lists);
    }

    public function testARowOfANewRecordNamesNoStoredOne(): void
    {
        $wrong = [];

        foreach (preg_grep('/^POST /', array_keys(self::$operations)) as $operation) {
            foreach ($this->rowsOf(self::$operations[$operation]['body'] ?? []) as $name => $list) {
                $rows = $list['items']['properties'];
                $conditions = array_merge(...array_values(array_column($rows, 'when')), ...[[]]);
                $asksForAnId = !isset($rows['id']) && in_array("required_without:{$name}.*.id", $conditions, true);

                if (isset($rows['_deleted']) || $asksForAnId) {
                    $wrong[] = "{$operation} {$name}";
                }
            }
        }

        self::assertSame([], $wrong);
    }

    /** Two of three readers sent one end of a range, which the API refuses. */
    public function testARangeStatesItsConditionOnBothEnds(): void
    {
        $wrong = [];
        $ranges = 0;

        foreach (self::$operations as $operation => $stated) {
            $query = $stated['query'] ?? [];

            foreach (preg_grep('/_from$/', array_keys($query)) as $from) {
                $to = preg_replace('/from$/', 'to', $from);
                $conditions = [$query[$from]['when'] ?? [], $query[$to]['when'] ?? []];
                $isRefusedAlone = $conditions === [["required_with:{$to}"], ["required_with:{$from}"]];
                $ranges += (int) $isRefusedAlone;

                if (!$isRefusedAlone && $conditions !== [[], []]) {
                    $wrong[] = "{$operation} {$from}";
                }
            }
        }

        self::assertSame([], $wrong);
        self::assertSame(77, $ranges);
    }

    public function testAnIdIsText(): void
    {
        $wrong = [];
        $ids = 0;

        foreach (self::$operations as $operation => $stated) {
            $fields = ($stated['query'] ?? []) + ($stated['body'] ?? []);

            foreach (preg_grep('/^(?!field_position_).*_id$/', array_keys($fields)) as $name) {
                $ids++;
                $wrong = [...$wrong, ...(in_array($fields[$name]['type'], ['integer', 'number'], true) ? ["{$operation} {$name}"] : [])];
            }
        }

        self::assertSame([], $wrong);
        self::assertGreaterThan(400, $ids);
    }

    public function testAnEngagementListTakesTheSameRulesInEveryCall(): void
    {
        $create = self::$operations['POST /organizations/{organization}/engagement/lists']['body']['rules'];
        $update = self::$operations['PUT /organizations/{organization}/engagement/lists/{engagementList}']['body']['rules'];
        $rule = $create['items']['properties'];

        self::assertSame($create, self::$operations['POST /organizations/{organization}/engagement/lists/preview']['body']['rules']);
        self::assertEquals($create['items'], $update['items']);
        self::assertSame('string|int|array<string>', $rule['value']['names']);
        self::assertSame($rule['value']['names'], $rule['rules']['items']['properties']['value']['names']);
    }

    public function testRowsThatFollowAnotherListSaySo(): void
    {
        $rows = static fn(string $operation, string $field): string => self::$operations[$operation]['body'][$field]['rows'];
        $line = self::$operations['PUT /organizations/{organization}/billing-schedules/{organizationBillingSchedule}']['body']['phases']['items']['properties']['line_items']['items']['properties'];

        self::assertStringContainsString('Where the invoice has lines, they decide its taxes', $rows('PUT /organizations/{organization}/invoices/{organizationInvoice}', 'taxes'));
        self::assertStringContainsString('with its `id` too', $line['name_lang_map']['note']);

        foreach (preg_grep('~billing-schedules/.*/reconfigure$~', array_keys(self::$operations)) as $operation) {
            self::assertStringContainsString('Left out, the stored ones are removed', $rows($operation, 'selected_group_items'));
        }
    }

    /** @param array<string, mixed> $expected */
    #[DataProvider('fields')]
    public function testAFieldIsAsTheApiTakesIt(string $operation, string $field, ?array $expected): void
    {
        [$method, $path] = explode(' ', $operation);
        $operation = "{$method} " . (str_starts_with($path, '/') ? $path : "/organizations/{organization}/{$path}");
        $fields = (self::$operations[$operation]['query'] ?? []) + (self::$operations[$operation]['body'] ?? []);
        $stated = array_intersect_key($fields[$field] ?? [], $expected ?? []);

        self::assertArrayHasKey($operation, self::$operations);
        self::assertEquals($expected, isset($fields[$field]) ? $stated + array_fill_keys(array_keys($expected ?? []), null) : null);
    }

    /** @return iterable<string, array{string, string, array<string, mixed>|null}> */
    public static function fields(): iterable
    {
        $required = ['required' => true];
        $ofAList = ['type' => 'array', 'one' => null];
        $ofOne = ['type' => 'array', 'one' => true];
        $range = static fn(string $other): array => ['when' => ["required_with:{$other}"]];

        $stated = [
            ['GET invoices', 'created_at_from', $range('created_at_to')],
            ['GET invoices', 'total_from', ['type' => 'number', 'when' => null]],
            ['GET bank-transactions', 'created_at_to', $range('created_at_from')],
            ['GET users/{organizationUser}/activity', 'updated_at_from', $range('updated_at_to')],
            ['POST service-integration/slack/test', 'type', $required],
            ['POST service-integration/slack/test', 'channel', $required],
            ['POST service-integration/gmail/connect', 'success_url', $required],
            ['POST service-integration/gmail/connect', 'failed_url', $required],
            ['GET preferences', 'locale', ['type' => 'string']],
            ['GET ' . self::PORTAL . 'report-schemas', 'title', ['type' => 'string']],
            ['GET ' . self::PORTAL . 'report-schemas', 'description', ['type' => 'string']],
            ['GET playbooks/{organizationPlaybook}/download', 'layout', ['enum' => ['standard', 'standard_with_toc']]],
            ['GET ' . self::PORTAL . 'playbooks/{organizationPlaybook}/download', 'layout', ['enum' => ['standard']]],
            ['GET ' . self::PORTAL . 'guidelines/{organizationGuideline}/download', 'layout', ['enum' => ['standard']]],
            ['GET prospects/analytics', 'start_date', null],
            ['GET prospects/analytics/{analyticsType}', 'start_date', $required],
            ['GET billing-schedules/analytics/{analyticsType}', 'direction', ['required' => null]],
            ['GET tenant-billing/catalog', 'currency', ['type' => 'string']],
            ['GET misc/determine-is-tax-charged', 'country_code', ['when' => ['required_without:organization_receiver_user_id']]],
            ['GET misc/determine-tax-rate-id', 'is_business_entity', ['when' => ['required_without:organization_receiver_user_id']]],
            ['GET misc/determine-tax-treatment', 'counterparty_country_code', ['when' => ['required_without:organization_user_id']]],
            ['GET misc/determine-payslip-line-codes', 'lines', null],
            ['POST api-credentials', 'credentials', ['required' => true, 'when' => null]],
            ['GET /organizations', 'ids', $ofAList],
            ['GET bank-transactions', 'ids', $ofAList],
            ['GET billing-schedules', 'ids', $ofAList],
            ['GET billing-schedules', 'frequency', $ofAList],
            ['GET engagement/lists', 'q_in', $ofAList],
            ['GET tax-classes/{organizationTaxClass}/connections', 'entity', $ofAList],
            ['GET tax-rates/{organizationTaxRate}/connections', 'entity', $ofAList],
            ['GET receipts', 'organization_invoice_id', $ofAList],
            ['GET ' . self::PORTAL . 'receipts', 'organization_invoice_id', $ofAList],
            ['GET users/{organizationUser}/overview/reports', 'organization_project_id', $ofAList],
            ['DELETE trashed-items', 'entities', $ofAList],
            ['GET invoices', 'ids', $ofOne],
            ['GET invoices', 'status', $ofOne],
            ['GET helpdesk/conversations', 'include_meta', $ofOne],
            ['GET /ai-agents', 'ids', null],
            ['GET invoices', 'total', ['type' => 'number']],
            ['GET invoices', 'total_to', ['type' => 'number']],
            ['GET receipts', 'total', ['type' => 'number']],
            ['GET ' . self::PORTAL . 'invoices', 'total', ['type' => 'number']],
            ['GET ' . self::PORTAL . 'invoices', 'total_from', ['type' => 'number']],
            ['GET ' . self::PORTAL . 'invoices', 'total_to', ['type' => 'number']],
            ['GET ' . self::PORTAL . 'receipts', 'total', ['type' => 'number']],
            ['GET receipts/analytics/{analyticsType}', 'organization_sender_user_id', ['type' => 'string']],
            ['GET receipts/analytics/{analyticsType}', 'organization_receiver_user_id', ['type' => 'string']],
            ['GET misc/calculate-billing-package-price', 'country_code', ['when' => ['required_without:organization_receiver_user_id']]],
            ['GET misc/calculate-billing-package-price', 'is_business_entity', ['when' => ['required_without:organization_receiver_user_id']]],
            ['POST settings/{key}', 'value', ['names' => 'string|int|float|bool|array<mixed>', 'nullable' => true]],
            ['POST /users/{user}/apps', 'documents', ['names' => 'array<string, mixed>|\stdClass', 'required' => true]],
            ['POST tax-events', 'document_date', ['when' => ['required_with:revenue_type']]],
        ];

        foreach ($stated as $case) {
            yield "{$case[0]} {$case[1]}" => $case;
        }
    }

    /**
     * @param array<string, array<string, mixed>> $fields
     * @return array<string, array<string, mixed>> The lists of rows, except those of a row that is replaced whole
     */
    private function rowsOf(array $fields, string $parent = ''): array
    {
        $lists = [];

        foreach ($fields as $name => $field) {
            $rows = $field['items']['properties'] ?? null;
            $isReplaced = ($field['rows'] ?? null) === 'replaced';
            $lists += $rows === null ? [] : ["{$parent}{$name}" => $field];
            $lists += $isReplaced ? [] : $this->rowsOf($rows ?? $field['properties'] ?? [], "{$parent}{$name}" . ($rows === null ? '.' : '.*.'));
        }

        return $lists;
    }
}
