<?php

declare(strict_types=1);

namespace Enlivy\Tools;

/** Writes the values a field allows as a type: as literals when they are few, and by the library's enum where it has one. */
final class AllowedValues
{
    private const int FEW = 12;

    private const int MOST_LITERALS = 15;

    /** @var array<class-string<\BackedEnum>, list<string>> */
    private array $enums = [];

    /** @var array<string, string> */
    private array $types = [];

    public function __construct()
    {
        $folder = dirname(__DIR__) . '/src/Enums';

        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($folder, \FilesystemIterator::SKIP_DOTS)) as $file) {
            $class = 'Enlivy\\Enums\\' . strtr(substr($file->getPathname(), strlen($folder) + 1, -4), '/', '\\');

            if (enum_exists($class) && is_subclass_of($class, \BackedEnum::class)) {
                $this->enums[$class] = array_map(strval(...), array_column($class::cases(), 'value'));
            }
        }

        ksort($this->enums);
    }

    /**
     * @param list<string|int> $values
     * @param string $place The operation and the field, which tell apart the enums that hold the same values
     */
    public function type(array $values, string $place): string
    {
        return $this->types[implode('|', $values) . " {$place}"] ??= $this->written($values, $place);
    }

    /** @param list<string|int> $values */
    private function written(array $values, string $place): string
    {
        $enum = $this->enum(array_map(strval(...), $values), $place);
        $isFew = count($values) <= ($enum === null ? self::MOST_LITERALS : self::FEW);

        return match (true) {
            $isFew => implode('|', array_map(static fn(string|int $value): string => var_export($value, true), $values)) . ($enum === null ? '' : "|\\{$enum}"),
            $enum !== null => "value-of<\\{$enum}>|\\{$enum}",
            default => 'string',
        };
    }

    /**
     * The enum of these values, or a wider one that is of this field by its name and its area.
     *
     * @param list<string> $values
     * @return class-string<\BackedEnum>|null
     */
    private function enum(array $values, string $place): ?string
    {
        $found = null;
        $best = 0;

        foreach ($this->enums as $class => $held) {
            if (array_diff($values, $held) !== []) {
                continue;
            }

            $isSame = count($values) === count($held);
            $ofPlace = $this->closeness($class, $place);
            $closeness = $ofPlace + ($isSame ? 10 : 0);
            $isMeant = $isSame || $ofPlace >= 4;

            if ($isMeant && $closeness > $best) {
                [$found, $best] = [$class, $closeness];
            }
        }

        return $found;
    }

    /** How many of the two names of an enum, its area and its own, the place holds: two points each. */
    private function closeness(string $class, string $place): int
    {
        $names = array_slice(explode('\\', $class), 2);
        $words = Name::words($place);
        $points = 0;

        foreach ($names as $name) {
            $own = Name::words($name);
            $endsPlace = array_slice($words, -count($own)) === $own;
            $isItsArea = $name !== end($names) && array_diff($own, $words) === [];
            $points += $endsPlace || $isItsArea ? 2 : 0;
        }

        return $points;
    }
}
