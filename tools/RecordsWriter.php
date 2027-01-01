<?php

declare(strict_types=1);

namespace Enlivy\Tools;

use Enlivy\ApiResource;
use Enlivy\EnlivyObject;
use Enlivy\Organization\User as OrganizationUser;

/** Writes the includes of each record in the docblock of the class that reads it, and which of the fields stated there by hand may be null. */
final class RecordsWriter
{
    /** @var array<class-string, list<array<string, mixed>>> */
    private readonly array $records;

    /** @param array{records: array<string, array<string, mixed>>, operations: array<string, array<string, mixed>>} $contract */
    public function __construct(array $contract)
    {
        $named = [];

        foreach ((new CallRecorder(array_keys($contract['operations'])))->calls() as $call) {
            $answers = $contract['operations'][$call->operation ?? '']['answers'] ?? null;

            if ($answers !== null && is_subclass_of((string) $call->answered, ApiResource::class)) {
                $named[$call->answered][is_string($answers) ? $answers : $call->name] = is_string($answers) ? $contract['records'][$answers] : $answers;
            }
        }

        foreach ($this->classes() as $class) {
            $name = $class === OrganizationUser::class ? 'OrganizationUser' : basename(str_replace('\\', '/', $class));
            $own = array_intersect_key($contract['records'], [$name => 1]);
            $named[$class] = $own + ($named[$class] ?? []);
        }

        $this->records = array_map(array_values(...), array_filter($named));
    }

    /** @return list<class-string> Every class a record is read as */
    public function classes(): array
    {
        $root = dirname(__DIR__) . '/src/';
        $files = glob("{$root}{,Organization/}*.php", GLOB_BRACE) ?: [];
        $classes = array_map(static fn(string $file): string => 'Enlivy\\' . str_replace(['/', '.php'], ['\\', ''], substr($file, strlen($root))), $files);

        return array_values(array_filter($classes, static fn(string $class): bool => is_subclass_of($class, ApiResource::class)));
    }

    /**
     * @param class-string $class
     * @return array<string, 'field'|string|array<string, mixed>|null>|null The names it may hold, each include with what it holds, or null when the contract answers no such record
     */
    public function held(string $class): ?array
    {
        if (!isset($this->records[$class])) {
            return null;
        }

        $fields = array_merge(...array_column($this->records[$class], 'fields'));
        $includes = array_replace(...array_reverse(array_column($this->records[$class], 'includes')) ?: [[]]);

        return array_fill_keys($fields, 'field') + $includes;
    }

    /**
     * @param class-string $class
     * @return list<string> The fields that are null in some answers, or that some calls leave out of theirs
     */
    public function nullable(string $class): array
    {
        $records = $this->records[$class] ?? [];
        $fields = array_column($records, 'fields');
        $leftOut = array_diff(array_merge(...$fields), count($fields) > 1 ? array_intersect(...$fields) : array_merge(...$fields));

        return array_values(array_unique([...array_merge(...array_column($records, 'nullable')), ...$leftOut]));
    }

    /** @return array<string, string> The type of each name the class states */
    public function stated(string $class): array
    {
        preg_match_all('/@property(?:-read)? (.+?) \$(\w+)/', (string) (new \ReflectionClass($class))->getDocComment(), $stated);

        return array_combine($stated[2], $stated[1]);
    }

    /** @return array<string, string> What each file would hold, for those that state something else now */
    public function changes(): array
    {
        $files = [];

        foreach (array_keys($this->records) as $class) {
            $file = (string) (new \ReflectionClass($class))->getFileName();
            $source = (string) file_get_contents($file);
            $files += array_diff([$file => $this->written($source, $class)], [$source]);
        }

        return $files;
    }

    /** @param class-string $class */
    private function written(string $source, string $class): string
    {
        $held = (array) $this->held($class);
        $source = $this->withNulls($source, $class, array_keys($held, 'field', true));
        $includes = array_filter($held, static fn(mixed $one): bool => $one !== 'field');
        $isStatedByHand = static fn(string $type): bool => $type !== 'mixed';
        $unknown = array_filter($includes, is_null(...));
        $includes = array_diff_key($includes, array_intersect_key($unknown, array_filter($this->stated($class), $isStatedByHand)));
        ksort($includes);

        if ($includes === []) {
            return $source;
        }

        $tags = array_map(static fn(string $name): string => '@property ' . self::type($includes[$name]) . " \${$name}", array_keys($includes));
        $source = Text::replaced(
            '~^(/\*\*(?:(?!\*/).)*\*/\n)?(?=(?:final )?class )~ms',
            static fn(array $found): string => Docblock::of($found[1] ?? '')->ending('/^@property(?:-read)? .+? \$(?:' . implode('|', array_keys($includes)) . ')\b/s', ...$tags)->text(''),
            $source,
            1,
        );
        $isNamed = str_contains(implode('', $tags), 'EnlivyObject');
        $isImported = str_contains($source, "\nuse " . EnlivyObject::class . ';') || !str_starts_with($class, 'Enlivy\\Organization\\');

        if (!$isNamed || $isImported) {
            return $source;
        }

        return str_replace("\nuse Enlivy\\ApiResource;\n", "\nuse Enlivy\\ApiResource;\nuse Enlivy\\EnlivyObject;\n", $source);
    }

    /**
     * @param class-string $class
     * @param list<string> $fields
     */
    private function withNulls(string $source, string $class, array $fields): string
    {
        $nullable = $this->nullable($class);

        return Text::replaced(
            '/(?<=@property )(?<type>.+?)(?:\|null)? \$(?<name>\w+)/',
            static function (array $stated) use ($fields, $nullable): string {
                if (!in_array($stated['name'], $fields, true) || $stated['type'] === 'mixed') {
                    return $stated[0];
                }

                return $stated['type'] . (in_array($stated['name'], $nullable, true) ? '|null' : '') . " \${$stated['name']}";
            },
            $source,
        );
    }

    /** @param string|array<string, mixed>|null $held */
    private static function type(string|array|null $held): string
    {
        $names = match (true) {
            $held === null => null,
            is_string($held) => ['data'],
            default => $held['fields'],
        };

        if ($names === null) {
            return 'mixed';
        }

        return '(EnlivyObject&object{' . implode(', ', array_map(static fn(string $name): string => "{$name}: mixed", $names)) . '})|null';
    }
}
