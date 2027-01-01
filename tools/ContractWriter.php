<?php

declare(strict_types=1);

namespace Enlivy\Tools;

/** Reads the published API document down to what a request may hold, and the names of what an answer holds. */
final class ContractWriter
{
    private const array METHODS = ['get', 'post', 'put', 'patch', 'delete'];

    private const array OF_AN_ADDITION = ['operations', 'in_document', 'query', 'body', 'records', 'fields', 'nullable'];

    private const array OF_A_FIELD = ['type', 'enum', 'items', 'values', 'properties', 'names', 'nullable', 'required', 'when', 'note', 'rows', 'one'];

    /**
     * @param array<string, mixed> $document
     * @param list<array{operations?: list<string>, in_document?: false, query?: array<string, mixed>, body?: array<string, mixed>, records?: list<string>, fields?: array<string, true|null>, nullable?: array<string, bool>}> $additions A field stated here takes the place of the document's, or, with no `type`, changes what it names of it, and a null takes it out; a `*` in an operation stands for any part of its path. `in_document` is false for operations the document leaves out. A record is named, or the operation that alone answers it
     * @return array<string, mixed>
     */
    public function contract(array $document, array $additions): array
    {
        $version = $document['info']['version'] ?? throw new \InvalidArgumentException('The document states no version');
        $operations = [];
        $answers = [];
        $ofRecords = array_values(array_filter($additions, static fn(array $addition): bool => isset($addition['records'])));
        $records = new AnsweredRecords($document['components'] ?? [], $ofRecords);

        foreach ($document['paths'] as $path => $item) {
            foreach (array_intersect_key($item, array_flip(self::METHODS)) as $method => $operation) {
                $answers[strtoupper($method) . ' ' . $path] = $records->answer($operation['responses'] ?? []);
                $operations[strtoupper($method) . ' ' . $path] = [
                    'query' => $this->query($operation['parameters'] ?? []),
                    'body' => $this->body($operation['requestBody']['content'] ?? []),
                ];
            }
        }

        $documented = array_keys($operations);

        foreach ($additions as $addition) {
            self::refuseUnknown($addition, self::OF_AN_ADDITION, implode(', ', $addition['operations'] ?? $addition['records'] ?? ['An addition']));
            self::refuseUnknownInFields($addition['query'] ?? [], '');
            self::refuseUnknownInFields($addition['body'] ?? [], '');

            foreach ($this->named($addition, $documented) as $name) {
                $held = $operations[$name] ?? [];
                $operations[$name] = [
                    'query' => $this->with($addition['query'] ?? [], $held['query'] ?? [], $name),
                    'body' => $this->with($addition['body'] ?? [], $held['body'] ?? [], $name),
                ];
            }
        }

        foreach (preg_grep('/^POST /', array_keys($operations)) as $name) {
            $operations[$name]['body'] = $this->ofANewRecord($operations[$name]['body']);
        }

        $unknown = array_diff(array_merge(...array_column($ofRecords, 'records')), array_keys($answers), array_keys($records->all()));

        if ($unknown !== []) {
            throw new \InvalidArgumentException(implode(', ', $unknown) . ': the document answers no such record');
        }

        foreach ($ofRecords as $addition) {
            foreach (array_intersect($addition['records'], array_keys($answers)) as $name) {
                $answers[$name]['answers'] = AnsweredRecords::with($addition, $answers[$name]['answers']);
            }
        }

        foreach ($answers as $name => $answer) {
            $operations[$name] += $answer;
        }

        return ['version' => $version, 'records' => $records->all(), 'operations' => $operations];
    }

    /**
     * @param array<string, array<string, mixed>|null> $stated
     * @param array<string, array<string, mixed>> $held
     * @return array<string, array<string, mixed>>
     */
    private function with(array $stated, array $held, string $place): array
    {
        $fields = [];
        $missing = array_diff_key(array_filter($stated, is_null(...)), $held);

        if ($missing !== []) {
            throw new \InvalidArgumentException("{$place} has no " . implode(', ', array_keys($missing)) . ' to take out');
        }

        foreach (array_filter($stated) as $name => $field) {
            $fields[$name] = isset($field['type']) ? $field : $this->changed($field, $held[$name] ?? null, "{$place} {$name}");
        }

        $isKept = static fn(?array $field): bool => $field !== null && !isset($field['type']);

        return array_replace(array_diff_key($held, array_filter($stated, static fn(?array $field): bool => !$isKept($field))), $fields);
    }

    /**
     * A row of a record that is not there yet names no stored one and removes none, so what the API asks for beside a row
     * without its `id` is always asked for.
     *
     * @param array<string, array<string, mixed>> $fields
     * @return array<string, array<string, mixed>>
     */
    private function ofANewRecord(array $fields, string $parent = ''): array
    {
        foreach ($fields as $name => $field) {
            $rows = $field['items']['properties'] ?? null;

            if ($rows === null) {
                continue;
            }

            $row = "{$parent}{$name}.*";
            $rows = isset($rows['_deleted']) ? array_diff_key($rows, ['id' => true, '_deleted' => true]) : $rows;
            $always = "required_without:{$row}.id";

            foreach (isset($rows['id']) ? [] : $rows as $inRow => $stated) {
                $conditions = $stated['when'] ?? [];

                if (in_array($always, $conditions, true)) {
                    $others = array_values(array_diff($conditions, [$always]));
                    $rows[$inRow] = array_diff_key($stated, ['when' => true]) + ($others === [] ? [] : ['when' => $others]) + ['required' => true];
                }
            }

            $fields[$name]['items']['properties'] = $this->ofANewRecord($rows, "{$row}.");
        }

        return $fields;
    }

    /**
     * @param array<string, mixed> $change
     * @param array<string, mixed>|null $field
     * @return array<string, mixed>
     */
    private function changed(array $change, ?array $field, string $place): array
    {
        if ($field === null) {
            throw new \InvalidArgumentException("{$place} is not in the document, so its addition states its type");
        }

        foreach (array_intersect(['items', 'values'], array_keys($change)) as $part) {
            $change[$part] = $this->with([$part => $change[$part]], $field, $place)[$part];
        }

        if (isset($change['properties'])) {
            $change['properties'] = $this->with($change['properties'], $field['properties'] ?? [], $place);
        }

        return array_filter($change + $field, static fn(mixed $value): bool => $value !== false);
    }

    /**
     * @param list<array<string, mixed>> $parameters
     * @return array<string, array<string, mixed>>
     */
    private function query(array $parameters): array
    {
        $fields = [];

        foreach ($parameters as $parameter) {
            $namesNoInclude = ($parameter['x-includes'] ?? null) === [];

            if (($parameter['in'] ?? null) !== 'query' || $namesNoInclude) {
                continue;
            }

            $field = $this->field($parameter['schema'], $parameter['required'] ?? false);

            if (isset($parameter['x-includes'])) {
                $names = array_column($parameter['x-includes'], 'name');
                $field = ['type' => 'array', 'items' => ['type' => 'string', 'enum' => $names]];
            }

            $fields[$parameter['name']] = $field;
        }

        return $fields;
    }

    /**
     * A file is stated by the multipart form alone, so a body is the union of its content types.
     *
     * @param array<string, array<string, mixed>> $content
     * @return array<string, array<string, mixed>>
     */
    private function body(array $content): array
    {
        $fields = [];

        foreach ($content as $type) {
            $fields += $this->properties($type['schema']);
        }

        return $fields;
    }

    /**
     * @param array<string, mixed> $schema
     * @return array<string, array<string, mixed>>
     */
    private function properties(array $schema): array
    {
        $required = $schema['required'] ?? [];
        $fields = [];

        foreach ($schema['properties'] ?? [] as $name => $property) {
            $fields[$name] = $this->field($property, in_array($name, $required, true));
        }

        return $fields;
    }

    /**
     * @param array<string, mixed> $schema
     * @return array<string, mixed>
     */
    private function field(array $schema, bool $isRequired): array
    {
        $isFile = ($schema['format'] ?? null) === 'binary';
        $field = ['type' => $isFile ? 'file' : $schema['type']];

        if ($schema['nullable'] ?? false) {
            $field['nullable'] = true;
        }

        if ($this->allowed($schema) !== []) {
            $field['enum'] = $this->allowed($schema);
        }

        if ($isRequired) {
            $field['required'] = true;
        }

        if ($this->conditions($schema) !== []) {
            $field['when'] = $this->conditions($schema);
        }

        if (isset($schema['properties'])) {
            $field['properties'] = $this->properties($schema);
        }

        if (isset($schema['items']['type'])) {
            $field['items'] = $this->field($schema['items'], false);
        }

        if (isset($schema['additionalProperties']['type'])) {
            $field['values'] = $this->field($schema['additionalProperties'], false);
        }

        return $field;
    }

    /**
     * The values a caller can know: some fields state a class of the API, or a stand-in for what the stored record holds.
     *
     * @param array<string, mixed> $schema
     * @return list<string|int>
     */
    private function allowed(array $schema): array
    {
        $values = array_values(array_filter($schema['enum'] ?? [], static fn(mixed $value): bool => $value !== null));
        $isUnknown = implode('', $values) === '' || preg_match('/\\\\|_stub$/', implode("\n", $values)) === 1;

        return $isUnknown ? [] : $values;
    }

    /**
     * A bare `prohibited` does not say in which case, so it says nothing of when the field is taken.
     *
     * @param array<string, mixed> $schema
     * @return list<string>
     */
    private function conditions(array $schema): array
    {
        return array_values(array_diff($schema['x-enlivy-conditional'] ?? [], ['prohibited']));
    }

    /**
     * @param array<string, mixed> $addition
     * @param list<string> $documented
     * @return list<string>
     */
    private function named(array $addition, array $documented): array
    {
        $isLeftOut = ($addition['in_document'] ?? true) === false;
        $found = [];

        foreach ($addition['operations'] ?? [] as $pattern) {
            $matching = array_values(array_filter($documented, static fn(string $name): bool => fnmatch($pattern, $name)));

            if ($isLeftOut === ($matching !== [])) {
                throw new \InvalidArgumentException("{$pattern}: " . ($isLeftOut ? 'the document has it, so take `in_document` out' : 'the document has no such operation'));
            }

            $found[] = $isLeftOut ? [$pattern] : $matching;
        }

        return array_merge(...$found);
    }

    /**
     * @param array<string, mixed> $stated
     * @param list<string> $known
     */
    private static function refuseUnknown(array $stated, array $known, string $place): void
    {
        $unknown = array_diff(array_keys($stated), $known);

        if ($unknown !== []) {
            throw new \InvalidArgumentException("{$place} states " . implode(', ', $unknown) . ', which no addition has');
        }
    }

    /** @param array<string, array<string, mixed>|null> $fields */
    private static function refuseUnknownInFields(array $fields, string $parent): void
    {
        foreach (array_filter($fields) as $name => $field) {
            self::refuseUnknown($field, self::OF_A_FIELD, $parent . $name);
            self::refuseUnknownInFields(array_intersect_key($field, ['items' => 1, 'values' => 1]), "{$parent}{$name}.");
            self::refuseUnknownInFields($field['properties'] ?? [], "{$parent}{$name}.");
        }
    }

    /**
     * One field a line, so that a change of the API reads as a change of the field, and one record or answer a line.
     *
     * @param array<string, mixed> $contract
     */
    public function json(array $contract): string
    {
        $operations = [];

        foreach ($contract['operations'] as $name => $operation) {
            $places = [];

            foreach (array_filter($operation) as $place => $held) {
                $places[] = '    ' . self::encoded($place) . ': ' . (in_array($place, ['query', 'body'], true) ? self::lines($held, '    ') : self::encoded($held));
            }

            $operations[] = '  ' . self::encoded($name) . ': ' . ($places === [] ? '{}' : "{\n" . implode(",\n", $places) . "\n  }");
        }

        $parts = [
            '"version": ' . self::encoded($contract['version']),
            '"records": ' . self::lines($contract['records'], ''),
            '"operations": ' . "{\n" . implode(",\n", $operations) . "\n}",
        ];

        return '{' . implode(', ', $parts) . "}\n";
    }

    /** @param array<string, mixed> $held */
    private static function lines(array $held, string $indent): string
    {
        $lines = array_map(static fn(string $name): string => "{$indent}  " . self::encoded($name) . ': ' . self::encoded($held[$name]), array_keys($held));

        return "{\n" . implode(",\n", $lines) . "\n{$indent}}";
    }

    private static function encoded(mixed $value): string
    {
        return json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
}
