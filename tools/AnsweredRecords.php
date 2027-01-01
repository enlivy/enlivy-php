<?php

declare(strict_types=1);

namespace Enlivy\Tools;

/** The records of the published document by name: their fields, their includes, and the record each operation answers. */
final class AnsweredRecords
{
    /** @var array<string, array<string, mixed>> */
    private readonly array $schemas;

    /** @var array<string, array<string, mixed>> */
    private readonly array $responses;

    /** @var array<string, array<string, mixed>> */
    private array $records = [];

    /**
     * @param array<string, array<string, mixed>> $components
     * @param list<array{records: list<string>, fields?: array<string, true|null>, nullable?: array<string, bool>}> $additions The fields a record holds and the document leaves out, and, with a null, those it states and the record does not hold; `nullable` names the fields whose null the document states wrong
     */
    public function __construct(array $components, private readonly array $additions = [])
    {
        $this->schemas = $components['schemas'] ?? [];
        $this->responses = $components['responses'] ?? [];
    }

    /** @return array<string, array<string, mixed>> Every record the answers read so far lead to */
    public function all(): array
    {
        $records = $this->records;

        foreach ($this->additions as $addition) {
            foreach (array_intersect($addition['records'], array_keys($records)) as $name) {
                $records[$name] = self::with($addition, $records[$name]);
            }
        }

        ksort($records);

        return $records;
    }

    /**
     * @param array{fields?: array<string, true|null>, nullable?: array<string, bool>} $addition
     * @param array<string, mixed> $record
     * @return array<string, mixed>
     */
    public static function with(array $addition, array $record): array
    {
        foreach (['fields', 'nullable'] as $list) {
            $names = array_replace(array_fill_keys($record[$list] ?? [], true), $addition[$list] ?? []);
            $record[$list] = array_keys(array_filter($names));
        }

        return array_filter($record);
    }

    /**
     * A list answers the record its items are. An object that is no record is stated where it is answered.
     *
     * @param array<int|string, array<string, mixed>> $responses
     * @return array{answers?: string|array<string, mixed>, is_list?: true}
     */
    public function answer(array $responses): array
    {
        $codes = array_filter(array_keys($responses), static fn(int|string $code): bool => str_starts_with((string) $code, '2'));
        $success = $responses[reset($codes)] ?? [];
        $success = $this->responses[basename($success['$ref'] ?? '')] ?? $success;
        $schema = $success['content']['application/json']['schema'] ?? [];
        $schema = $schema['properties']['data'] ?? $schema;
        $held = $this->held($schema);

        if ($held === null) {
            return [];
        }

        return ['answers' => $held] + (isset($schema['items']) ? ['is_list' => true] : []);
    }

    /**
     * @param array<string, mixed> $schema
     * @return array<string, mixed>
     */
    private function record(array $schema): array
    {
        $properties = $schema['properties'] ?? [];
        $isInclude = static fn(array $property): bool => isset($property['x-include']);
        $includes = array_filter($properties, $isInclude);
        $fields = array_diff_key($properties, $includes);

        return array_filter([
            'fields' => array_map(strval(...), array_keys($fields)),
            'nullable' => array_keys(array_filter($fields, static fn(array $field): bool => $field['nullable'] ?? false)),
            'includes' => array_map($this->included(...), $includes),
            'objects' => array_filter(array_map($this->held(...), $fields)),
        ]);
    }

    /**
     * The record an include holds under `data`, the names of an object that stands there itself, or null for any other value.
     *
     * @param array<string, mixed> $include
     * @return string|array<string, mixed>|null
     */
    private function included(array $include): string|array|null
    {
        if (isset($include['properties']['data'])) {
            return $this->held($include['properties']['data']);
        }

        $reference = $include['allOf'][0]['$ref'] ?? null;
        $names = $this->record($reference === null ? $include : $this->schemas[basename($reference)]);

        return $names === [] ? null : $names;
    }

    /**
     * The record a value is, or the names in an object that is none.
     *
     * @param array<string, mixed> $schema
     * @return string|array<string, mixed>|null
     */
    private function held(array $schema): string|array|null
    {
        $schema = $schema['items'] ?? $schema['allOf'][0] ?? $schema;

        if (isset($schema['$ref'])) {
            return $this->named(basename($schema['$ref']));
        }

        $names = $this->record($schema);

        return $names === [] ? null : $names;
    }

    /** Without the `Organization` it starts with, unless that names another record. */
    private function named(string $schema): string
    {
        $short = (string) preg_replace('/^Organization(?=.)/', '', $schema);
        $name = isset($this->schemas[$short]) ? $schema : $short;

        if (!isset($this->records[$name])) {
            $this->records[$name] = [];
            $this->records[$name] = $this->record($this->schemas[$schema]);
        }

        return $name;
    }
}
