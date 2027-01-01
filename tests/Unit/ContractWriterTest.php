<?php

declare(strict_types=1);

namespace Enlivy\Tests\Unit;

use Enlivy\Tools\ContractWriter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ContractWriterTest extends TestCase
{
    public function testADocumentIsReadDownToWhatARequestMayHold(): void
    {
        $contract = (new ContractWriter())->contract($this->document(), []);

        self::assertSame('1.2.3', $contract['version']);
        self::assertSame([
            'query' => [
                'limit' => ['type' => 'integer'],
                'include' => ['type' => 'array', 'items' => ['type' => 'string', 'enum' => ['lines']]],
            ],
            'body' => [
                'kind' => ['type' => 'string', 'nullable' => true, 'enum' => ['a', 'b'], 'required' => true],
                'lines' => ['type' => 'array', 'items' => ['type' => 'object', 'properties' => ['code' => ['type' => 'string', 'required' => true]]]],
                'names' => ['type' => 'object', 'when' => ['required_without:kind'], 'values' => ['type' => 'string']],
                'stored' => ['type' => 'string'],
                'file' => ['type' => 'file'],
            ],
        ], $contract['operations']['POST /orders']);
    }

    public function testAnAdditionTakesThePlaceOfTheFieldItNames(): void
    {
        $contract = (new ContractWriter())->contract($this->document(), [
            ['operations' => ['POST /or*'], 'query' => ['limit' => ['type' => 'string'], 'q' => ['type' => 'string']]],
            ['operations' => ['POST /left-out'], 'in_document' => false, 'body' => ['name' => ['type' => 'string', 'required' => true]]],
        ]);

        self::assertSame(['limit' => ['type' => 'string'], 'q' => ['type' => 'string']], array_diff_key($contract['operations']['POST /orders']['query'], ['include' => 1]));
        self::assertSame(['name' => ['type' => 'string', 'required' => true]], $contract['operations']['POST /left-out']['body']);
    }

    public function testAnAdditionWithoutATypeChangesWhatItNamesAlone(): void
    {
        $contract = (new ContractWriter())->contract($this->document(), [['operations' => ['POST /orders'], 'body' => [
            'kind' => ['required' => false, 'when' => ['required_unless:stored,a']],
            'lines' => ['items' => ['properties' => ['code' => ['when' => ['missing_with:kind']]]]],
        ]]]);
        $body = $contract['operations']['POST /orders']['body'];

        self::assertEquals(['type' => 'string', 'nullable' => true, 'enum' => ['a', 'b'], 'when' => ['required_unless:stored,a']], $body['kind']);
        self::assertEquals(['type' => 'string', 'required' => true, 'when' => ['missing_with:kind']], $body['lines']['items']['properties']['code']);
    }

    public function testARowOfANewRecordTakesNoIdAndMustHoldWhatItWouldNameWithOne(): void
    {
        $document = $this->document();
        $document['paths']['/orders']['put'] = [];
        $contract = (new ContractWriter())->contract($document, [['operations' => ['POST /orders', 'PUT /orders'], 'body' => [
            'groups' => ['type' => 'array', 'items' => ['type' => 'object', 'properties' => [
                'id' => ['type' => 'string'],
                '_deleted' => ['type' => 'boolean'],
                'name' => ['type' => 'string', 'when' => ['required_without:groups.*.id']],
            ]]],
        ]]]);

        self::assertSame(['name' => ['type' => 'string', 'required' => true]], $contract['operations']['POST /orders']['body']['groups']['items']['properties']);
        self::assertSame(['id', '_deleted', 'name'], array_keys($contract['operations']['PUT /orders']['body']['groups']['items']['properties']));
    }

    public function testAnAdditionOfNullTakesAFieldOut(): void
    {
        $contract = (new ContractWriter())->contract($this->document(), [['operations' => ['POST /orders'], 'query' => ['limit' => null]]]);

        self::assertSame(['include'], array_keys($contract['operations']['POST /orders']['query']));
    }

    public function testAnAdditionNamesTheTypeOfAFieldTheDocumentDoesNotHave(): void
    {
        $this->expectExceptionMessage('POST /orders slip is not in the document');

        (new ContractWriter())->contract($this->document(), [['operations' => ['POST /orders'], 'body' => ['slip' => ['required' => true]]]]);
    }

    public function testAnAnswerIsReadDownToTheNamesOfItsRecord(): void
    {
        $contract = (new ContractWriter())->contract($this->answering(), [['records' => ['Order'], 'fields' => ['slip' => null, 'left_out' => true]]]);

        self::assertSame(['answers' => 'Order', 'is_list' => true], array_intersect_key($contract['operations']['GET /orders'], ['answers' => 1, 'is_list' => 1]));
        self::assertSame(['answers' => ['fields' => ['count']]], array_intersect_key($contract['operations']['GET /orders/totals'], ['answers' => 1, 'is_list' => 1]));
        self::assertArrayNotHasKey('answers', $contract['operations']['DELETE /orders']);
        self::assertSame(['Order', 'OrganizationUser'], array_keys($contract['records']));
        self::assertSame([
            'fields' => ['id', 'total', 'left_out'],
            'includes' => ['buyer' => 'OrganizationUser', 'parent' => 'Order', 'paid' => ['fields' => ['at']], 'tag_ids' => null],
            'objects' => ['total' => ['fields' => ['amount']]],
        ], $contract['records']['Order']);
    }

    public function testAnAdditionCorrectsWhichFieldsOfARecordMayBeNull(): void
    {
        $document = $this->answering();
        $properties = &$document['components']['schemas']['OrganizationOrder']['properties'];
        $properties['slip']['nullable'] = true;
        $properties['total']['nullable'] = true;
        $correct = static fn(array $fields): array => [['records' => ['Order'], 'nullable' => $fields]];

        self::assertSame(['slip', 'total'], (new ContractWriter())->contract($document, [])['records']['Order']['nullable']);
        self::assertSame(['total', 'id'], (new ContractWriter())->contract($document, $correct(['slip' => false, 'id' => true]))['records']['Order']['nullable']);
    }

    /**
     * @param array<string, mixed> $addition
     * @param array<string, mixed> $left Of the document, in the place of its own
     */
    #[DataProvider('refused')]
    public function testWhatCannotBeReadIsRefused(string $message, array $addition, array $left = []): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage($message);

        (new ContractWriter())->contract($left + $this->document(), [$addition]);
    }

    /** @return iterable<string, array<mixed>> */
    public static function refused(): iterable
    {
        $of = static fn(array $field, string $operation = 'POST /orders'): array => ['operations' => [$operation], 'body' => ['kind' => $field]];

        yield 'a document without a version' => ['The document states no version', $of(['note' => 'a']), ['info' => []]];
        yield 'an operation the document does not have' => ['POST /ordres: the document has no such operation', $of(['note' => 'a'], 'POST /ordres')];
        yield 'a pattern that finds none' => ['GET /orders*: the document has no such operation', $of(['note' => 'a'], 'GET /orders*')];
        yield 'one said to be left out that is there' => ['POST /orders: the document has it', ['in_document' => false] + $of(['note' => 'a'])];
        yield 'a misspelled key' => ['POST /orders states bdy, which no addition has', ['operations' => ['POST /orders'], 'bdy' => []]];
        yield 'a misspelled key of a field' => ['kind states nulable, which no addition has', $of(['nulable' => true])];
        yield 'a misspelled key of a row' => [
            'rows.items.id states requird, which no addition has',
            ['operations' => ['POST /orders'], 'body' => ['rows' => ['type' => 'array', 'items' => ['type' => 'object', 'properties' => ['id' => ['type' => 'string', 'requird' => true]]]]]],
        ];
        yield 'a field to take out that is not there' => ['POST /orders has no limt to take out', ['operations' => ['POST /orders'], 'query' => ['limt' => null]]];
    }

    public function testAnAdditionNamesARecordTheDocumentAnswers(): void
    {
        $this->expectExceptionMessage('Ordr: the document answers no such record');

        (new ContractWriter())->contract($this->answering(), [['records' => ['Ordr'], 'nullable' => ['id' => true]]]);
    }

    public function testTheFileHoldsWhatTheContractHolds(): void
    {
        $writer = new ContractWriter();
        $contract = $writer->contract($this->answering(), []);

        self::assertSame($contract, array_replace_recursive($contract, json_decode($writer->json($contract), true)));
        self::assertSame(array_keys($contract['records']), array_keys(json_decode($writer->json($contract), true)['records']));
    }

    /** @return array<string, mixed> */
    private function answering(): array
    {
        $of = static fn(array $schema): array => ['responses' => ['200' => ['content' => ['application/json' => ['schema' => ['type' => 'object', 'properties' => ['data' => $schema]]]]]]];
        $order = ['$ref' => '#/components/schemas/OrganizationOrder'];
        $under = static fn(array $schema): array => ['type' => 'object', 'properties' => ['data' => $schema], 'x-include' => 'on_request'];

        return ['info' => ['version' => '1.2.3'], 'paths' => [
            '/orders' => ['get' => $of(['type' => 'array', 'items' => $order]), 'delete' => ['responses' => ['204' => ['description' => 'Deleted']]]],
            '/orders/totals' => ['get' => $of(['type' => 'object', 'properties' => ['count' => ['type' => 'integer']]])],
        ], 'components' => ['schemas' => [
            'User' => ['type' => 'object'],
            'Unused' => ['type' => 'object'],
            'OrganizationUser' => ['type' => 'object', 'properties' => ['id' => ['type' => 'string']]],
            'OrganizationOrder' => ['type' => 'object', 'properties' => [
                'id' => ['type' => 'string'],
                'slip' => ['type' => 'string'],
                'total' => ['type' => 'object', 'properties' => ['amount' => ['type' => 'number']]],
                'buyer' => $under(['$ref' => '#/components/schemas/OrganizationUser']),
                'parent' => $under($order),
                'paid' => ['type' => 'object', 'properties' => ['at' => ['type' => 'string']], 'x-include' => 'on_request'],
                'tag_ids' => ['type' => 'array', 'items' => [], 'x-include' => 'on_request'],
            ]],
        ]]];
    }

    /** @return array<string, mixed> */
    private function document(): array
    {
        $json = [
            'kind' => ['type' => 'string', 'nullable' => true, 'enum' => ['a', 'b', null]],
            'lines' => ['type' => 'array', 'items' => ['type' => 'object', 'required' => ['code'], 'properties' => ['code' => ['type' => 'string']]]],
            'names' => ['type' => 'object', 'additionalProperties' => ['type' => 'string'], 'x-enlivy-conditional' => ['prohibited', 'required_without:kind']],
            'stored' => ['type' => 'string', 'enum' => ['order_stub']],
        ];

        return ['info' => ['version' => '1.2.3'], 'paths' => ['/orders' => ['parameters' => [], 'post' => [
            'parameters' => [
                ['in' => 'path', 'name' => 'order', 'schema' => ['type' => 'string']],
                ['in' => 'query', 'name' => 'limit', 'schema' => ['type' => 'integer']],
                ['in' => 'query', 'name' => 'include', 'schema' => ['type' => 'string'], 'x-includes' => [['name' => 'lines']]],
            ],
            'requestBody' => ['content' => [
                'application/json' => ['schema' => ['type' => 'object', 'required' => ['kind'], 'properties' => $json]],
                'multipart/form-data' => ['schema' => ['type' => 'object', 'properties' => $json + ['file' => ['type' => 'string', 'format' => 'binary']]]],
            ]],
        ]]]];
    }
}
