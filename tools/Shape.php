<?php

declare(strict_types=1);

namespace Enlivy\Tools;

/** Writes the fields of a call as a PHPDoc array shape. */
final class Shape
{
    private const int LONGEST_LINE = 110;

    /** @var array<string, string> The name of each shape that is written once, by its text */
    private array $named = [];

    public function __construct(private readonly AllowedValues $values, private readonly string $operation) {}

    /** @param array<string, string> $named */
    public function with(array $named): self
    {
        $shape = clone $this;
        $shape->named = $named;

        return $shape;
    }

    /**
     * @param array<string, array<string, mixed>> $fields
     * @param string $parent The field that holds these, under its full name
     */
    public function text(array $fields, string $parent = ''): string
    {
        $written = [];

        foreach ($fields as $name => $field) {
            $key = preg_match('/^[A-Za-z_]\w*$/', (string) $name) === 1 ? $name : var_export((string) $name, true);
            $mark = self::isRequired($field, $parent) ? '' : '?';
            $written[] = "{$key}{$mark}: " . $this->type($field, $parent === '' ? (string) $name : "{$parent}.{$name}");
        }

        $line = 'array{' . implode(', ', $written) . '}';
        $isShort = strlen($line) <= self::LONGEST_LINE && !str_contains($line, "\n");

        if (count($written) < 3 && $isShort) {
            return $line;
        }

        $lines = array_map(static fn(string $one): string => '    ' . str_replace("\n", "\n    ", self::wrapped($one)) . ",\n", $written);

        return "array{\n" . implode('', $lines) . '}';
    }

    /** A long union goes on, over as many lines as it takes, one step further in. */
    private static function wrapped(string $field): string
    {
        if (strlen($field) <= self::LONGEST_LINE || str_contains($field, "\n")) {
            return $field;
        }

        $lines = [];
        $line = '';

        foreach (explode('|', $field) as $index => $type) {
            $part = $index === 0 ? $type : "|{$type}";

            if ($line !== '' && strlen($line . $part) > self::LONGEST_LINE) {
                $lines[] = $line;
                $line = '    ';
            }

            $line .= $part;
        }

        return implode("\n", [...$lines, $line]);
    }

    /**
     * The fields each of these holds itself, by its full name.
     *
     * @param array<string, array<string, mixed>> $fields
     * @return array<string, array<string, array<string, mixed>>>
     */
    public static function held(array $fields, string $parent = ''): array
    {
        $held = [];

        foreach ($fields as $name => $field) {
            $full = $parent === '' ? (string) $name : "{$parent}.{$name}";
            $held[$full] = $field['properties'] ?? [];
            $held["{$full}.*"] = $field['items']['properties'] ?? $field['values']['properties'] ?? [];
        }

        return array_filter($held);
    }

    /** @param array<string, mixed> $field */
    public static function isRequired(array $field, string $parent = ''): bool
    {
        return ($field['required'] ?? false) || ($parent !== '' && in_array("required_with:{$parent}", $field['when'] ?? [], true));
    }

    /** @param array<string, mixed> $field */
    private function type(array $field, string $full): string
    {
        $type = match (true) {
            isset($field['names']) => $field['names'],
            isset($field['enum']) && $field['type'] !== 'number' => $this->values->type($field['enum'], "{$this->operation} {$full}"),
            isset($field['properties']) => $this->object($field['properties'], $full),
            $field['type'] === 'array' => $this->list($field, $full),
            $field['type'] === 'object' => 'array<string, ' . (isset($field['values']) ? $this->type($field['values'], "{$full}.*") : 'mixed') . '>',
            default => match ($field['type']) {
                'integer' => 'int',
                'number' => 'int|float|string',
                'boolean' => 'bool',
                'file' => '\CURLFile|\CURLStringFile',
                default => $field['type'],
            },
        };

        $isNullable = ($field['nullable'] ?? false) && $type !== 'mixed';

        return $type . ($isNullable ? '|null' : '');
    }

    /** @param array<string, mixed> $field */
    private function list(array $field, string $full): string
    {
        $item = isset($field['items']) ? $this->type($field['items'], "{$full}.*") : 'mixed';

        return (($field['one'] ?? false) ? "{$item}|" : '') . "array<{$item}>";
    }

    /** @param array<string, array<string, mixed>> $fields */
    private function object(array $fields, string $full): string
    {
        $written = (new self($this->values, $this->operation))->text($fields, $full);

        return $this->named[$written] ?? $this->text($fields, $full);
    }
}
