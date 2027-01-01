<?php

declare(strict_types=1);

namespace Enlivy\Tests\Unit;

use Enlivy\Tools\AllowedValues;
use Enlivy\Tools\FieldNotes;
use Enlivy\Tools\Shape;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class FieldNotesTest extends TestCase
{
    /** @param list<string> $when */
    #[DataProvider('conditions')]
    public function testAConditionReadsAsASentence(array $when, string $sentence): void
    {
        self::assertSame(["`field` is {$sentence}"], FieldNotes::cases(['field' => ['type' => 'string', 'when' => $when]]));
    }

    /** @return iterable<string, array{list<string>, string}> */
    public static function conditions(): iterable
    {
        yield 'unless' => [['required_unless:source,external'], 'required unless `source` is `external`'];
        yield 'several values' => [['required_if:type,a,b,c'], 'required when `type` is `a`, `b` or `c`'];
        yield 'all of them' => [['required_without_all:a,b'], 'required without `a` and `b`'];
        yield 'refused in every other case' => [['prohibited_unless:type,a', 'required_if:type,a'], 'required when `type` is `a`, and refused otherwise'];
        yield 'refused in that case' => [['prohibited_if:type,a', 'required_unless:type,a'], 'required unless `type` is `a`, and refused then'];
        yield 'two conditions' => [['missing_with:b', 'required_with:a'], 'required with `a`, and refused with `b`'];
        yield 'a text' => [['required for a business role'], 'required for a business role'];
        yield 'a text that names a rule' => [['required without `a`, unless `b` is `c`'], 'required without `a`, unless `b` is `c`'];
        yield 'a rule not met before' => [['accepted_if:type,a'], 'accepted if `type` is `a`'];
        yield 'another one' => [['same:other'], 'same `other`'];
        yield 'one with nothing named' => [['present'], 'present'];
    }

    public function testWhatIsMostlyRequiredIsSaidFirst(): void
    {
        $notes = FieldNotes::cases([
            'a' => ['type' => 'string', 'when' => ['required_with:b']],
            'lines' => ['type' => 'array', 'when' => ['required_unless:source,external'], 'items' => ['type' => 'object', 'properties' => [
                'tax' => ['type' => 'string', 'when' => ['missing_with:lines.*.rate']],
            ]]],
        ]);

        self::assertSame(['`lines` is required unless `source` is `external`', '`a` is required with `b`', '`lines.*.tax` is refused with `rate`'], $notes);
    }

    public function testFieldsOfOneSentenceShareItsLine(): void
    {
        self::assertSame([
            '`total` and `lines.*.price` are required when `source` is `external`',
            '`taxes.*.scheme` and `taxes.*.country` are sent together',
            '`currency` and `taxes.*.currency` are each one of `currency_list`',
            '`user_id` and `account_id` are refused with the field of the same name without `_id`',
        ], FieldNotes::cases([
            'currency' => ['type' => 'string', 'when' => ['one of currency_list']],
            'user_id' => ['type' => 'string', 'when' => ['missing_with:user']],
            'account_id' => ['type' => 'string', 'when' => ['missing_with:account']],
            'total' => ['type' => 'number', 'when' => ['required_if:source,external']],
            'lines' => ['type' => 'array', 'items' => ['type' => 'object', 'properties' => ['price' => ['type' => 'number', 'when' => ['required_if:source,external']]]]],
            'taxes' => ['type' => 'array', 'items' => ['type' => 'object', 'properties' => [
                'scheme' => ['type' => 'string', 'when' => ['required_with:taxes.*.country']],
                'country' => ['type' => 'string', 'when' => ['required_with:taxes.*.scheme']],
                'currency' => ['type' => 'string', 'when' => ['one of currency_list']],
            ]]],
        ]));
    }

    public function testARangeIsSentWhole(): void
    {
        $range = static fn(string $name): array => [
            "{$name}_from" => ['type' => 'string', 'when' => ["required_with:{$name}_to"]],
            "{$name}_to" => ['type' => 'string', 'when' => ["required_with:{$name}_from"]],
        ];

        self::assertSame(['send both `due_at_from` and `due_at_to`, or neither: one alone is refused'], FieldNotes::cases($range('due_at')));
        self::assertSame([
            "send both ends of a range, or neither: one alone is refused. They are `due_at_from` and `due_at_to`,\n  `paid_at_from` and `paid_at_to`",
        ], FieldNotes::cases($range('due_at') + $range('paid_at')));
    }

    public function testWhatBecomesOfStoredRowsIsSaidOnceForAllTheListsItHoldsFor(): void
    {
        $rows = static fn(string $kind, array $fields = []): array => ['type' => 'array', 'rows' => $kind, 'items' => ['type' => 'object', 'properties' => $fields]];

        $notes = array_map(static fn(string $note): string => str_replace("\n  ", ' ', $note), FieldNotes::rows([
            'phases' => $rows('changed', ['lines' => $rows('changed')]),
            'steps' => $rows('replaced'),
            'days' => $rows('a day already recorded is changed'),
            'name' => ['type' => 'string'],
        ]));

        self::assertSame([
            '`phases` and `phases.*.lines`: a row with the `id` of a stored one changes it, one without `id` is added beside the stored ones, and one with `id` and `_deleted` is removed. What you leave out stays',
            '`steps`: what you send takes the place of every stored row, so send them all',
            '`days`: a day already recorded is changed',
        ], $notes);
    }

    public function testAFieldWhoseNameDoesNotSayItStatesWhatToSend(): void
    {
        self::assertSame(['`lines.*.hash`: your own key'], FieldNotes::meanings([
            'name' => ['type' => 'string'],
            'lines' => ['type' => 'array', 'items' => ['type' => 'object', 'properties' => ['hash' => ['type' => 'string', 'note' => 'your own key']]]],
        ]));
    }

    public function testALongUnionGoesOnOverSeveralLines(): void
    {
        $values = array_map(static fn(int $number): string => "a_rather_long_value_{$number}", range(1, 12));
        $written = (new Shape(new AllowedValues(), 'POST /orders'))->text(['kind' => ['type' => 'string', 'enum' => $values, 'required' => true]]);

        self::assertSame("array{kind: '" . implode("'|'", $values) . "',}", (string) preg_replace('/\n */', '', $written));
        self::assertLessThanOrEqual(120, max(array_map(strlen(...), explode("\n", $written))));
    }
}
