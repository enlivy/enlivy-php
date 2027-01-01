<?php

declare(strict_types=1);

namespace Enlivy\Tools;

/** The shapes a class writes once: one that several of its methods take, and one that several of its fields hold. */
final class NamedShapes
{
    private const int FEWEST_FIELDS = 4;

    /** @var array<string, array{names: list<string>, count: int, fields: array<string, array<string, mixed>>, parent: string, shape: Shape}> By the text of the shape */
    private array $found = [];

    /** @var array<string, string> The name of each shape, by its text */
    private array $names = [];

    /** @param array<string, StatedFields> $stated */
    public function __construct(array $stated, string $source)
    {
        $resource = preg_match('/^(?:final |abstract )*class (\w+?)(?:Service)? /m', $source, $class) === 1 ? $class[1] : '';

        foreach ($stated as $name => $one) {
            $subject = match (true) {
                $one->isOnUse => Name::studly(substr($name, 3)),
                in_array($name, ['create', 'update'], true) => $resource,
                default => ucfirst($name),
            };
            $this->find($one->shape, $one->fields, '', array_values(array_unique([$subject, $resource . $subject])), $one->isOnUse && count($one->fields) > 2);
        }

        $this->name();
    }

    public function type(StatedFields $stated): string
    {
        return $this->names[$stated->shape->text($stated->fields)] ?? $stated->shape->with($this->names)->text($stated->fields);
    }

    /** @return list<string> */
    public function tags(): array
    {
        $tags = [];

        foreach ($this->names as $text => $name) {
            $one = $this->found[$text];
            $tags[] = "@phpstan-type {$name} " . $one['shape']->with($this->names)->text($one['fields'], $one['parent']);
        }

        return $tags;
    }

    /**
     * @param array<string, array<string, mixed>> $fields
     * @param list<string> $names What it may be called, the shortest first
     */
    private function find(Shape $shape, array $fields, string $parent, array $names, bool $isNamed = false): void
    {
        $text = $shape->text($fields, $parent);
        $isKnown = isset($this->found[$text]);
        $this->found[$text] ??= ['names' => $names, 'count' => $isNamed ? 1 : 0, 'fields' => $fields, 'parent' => $parent, 'shape' => $shape];
        $this->found[$text]['count']++;

        if ($isKnown) {
            $common = array_values(array_intersect(Name::words($this->found[$text]['names'][0]), Name::words($names[0])));
            $this->found[$text]['names'] = $common === [] ? $this->found[$text]['names'] : [Name::studly(implode('_', $common)), ...$this->found[$text]['names']];

            return;
        }

        foreach (Shape::held($fields, $parent) as $full => $held) {
            $path = array_values(array_diff(explode('.', $full), ['*']));
            $subject = Name::studly($path[count($path) - 1]);
            $wider = count($path) > 1 ? Name::studly($path[count($path) - 2]) : $names[count($names) - 1];
            $this->find($shape, $held, $full, [$subject, $wider . $subject]);
        }
    }

    private function name(): void
    {
        foreach ($this->found as $text => $one) {
            $isLarge = count($one['fields']) >= self::FEWEST_FIELDS || str_contains($text, "\n");

            if ($one['count'] < 2 || !$isLarge) {
                continue;
            }

            $taken = array_values($this->names);
            $free = array_values(array_filter($one['names'], static fn(string $name): bool => !in_array("{$name}Fields", $taken, true)));
            $number = 2;

            while ($free === []) {
                $name = $one['names'][count($one['names']) - 1] . $number++;
                $free = in_array("{$name}Fields", $taken, true) ? [] : [$name];
            }

            $this->names[$text] = "{$free[0]}Fields";
        }
    }
}
