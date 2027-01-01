<?php

declare(strict_types=1);

namespace Enlivy\Util;

use Enlivy\Collection;
use Enlivy\EnlivyObject;
use Enlivy\Exception\InvalidArgumentException;

/**
 * What a query string can carry. `http_build_query()` drops an object it finds no public property on, and a filter that
 * is dropped widens the call.
 *
 * @internal
 */
final class Query
{
    private const int DEEPEST = 32;

    private const string SENDABLE = 'Pass a string, a number, a boolean or an array of them.';

    /**
     * @param array<int|string, mixed> $params
     * @return array<int|string, mixed>
     *
     * @throws InvalidArgumentException When a value has no form a query string can carry
     */
    public static function sendable(#[\SensitiveParameter] array $params): array
    {
        // A new array: one of the caller's may hold references, and a value written into it would reach their variable
        $sendable = [];

        foreach ($params as $key => $value) {
            $sendable[$key] = self::value((string) $key, $value);
        }

        return $sendable;
    }

    /** Whether the API would read the value as not given: it trims a text and takes an empty one for null. */
    public static function isBlank(#[\SensitiveParameter] mixed $value): bool
    {
        return match (true) {
            is_array($value) => array_filter($value, static fn(mixed $item): bool => !self::isBlank($item)) === [],
            is_string($value) => Text::isBlank($value),
            default => $value === null,
        };
    }

    private static function value(string $key, #[\SensitiveParameter] mixed $value, int $depth = 0): mixed
    {
        if ($depth > self::DEEPEST) {
            throw new InvalidArgumentException(
                "\"{$key}\" holds itself, or a value more than " . self::DEEPEST . ' levels deep, which cannot be sent in a query. ' . self::SENDABLE,
            );
        }

        if ($value instanceof \DateTimeInterface) {
            throw new InvalidArgumentException(
                "\"{$key}\" holds a date object. Format it as the filter takes it, such as \$date->format('Y-m-d').",
            );
        }

        $value = match (true) {
            $value instanceof \SplFileInfo, $value instanceof EnlivyObject && !$value instanceof Collection => $value,
            $value instanceof \Traversable => self::items($value, $key) ?: self::textOf($value),
            $value instanceof \BackedEnum => $value->value,
            $value instanceof \Stringable => (string) $value,
            is_object($value) && !$value instanceof \UnitEnum => get_object_vars($value) ?: $value,
            default => $value,
        };

        $isResource = is_resource($value) || gettype($value) === 'resource (closed)';

        if (is_object($value) || $isResource) {
            throw new InvalidArgumentException(
                "\"{$key}\" holds a value of type " . get_debug_type($value) . ', which cannot be sent in a query. ' . self::SENDABLE,
            );
        }

        if (!is_array($value)) {
            return $value;
        }

        $sendable = [];

        foreach ($value as $name => $item) {
            $sendable[$name] = self::value($key, $item, $depth + 1);
        }

        return $sendable;
    }

    /**
     * An XML element is iterated by its children, so one that holds a text yields nothing. An empty collection does too,
     * and its text is a notation of its own, never a value: it stays an empty list.
     *
     * @param \Traversable<mixed, mixed> $value
     * @return string|array{}
     */
    private static function textOf(#[\SensitiveParameter] \Traversable $value): string|array
    {
        $isCollection = $value instanceof \ArrayAccess || $value instanceof \JsonSerializable;

        if ($isCollection || !$value instanceof \Stringable) {
            return [];
        }

        return (string) $value;
    }

    /**
     * A key given twice, as generators do, never replaces the item before it. The elements of one XML name are a list:
     * each comes under that name.
     *
     * @param \Traversable<mixed, mixed> $values
     * @return array<int|string, mixed>
     *
     * @throws InvalidArgumentException When PHP cannot read it, as a generator that was read before
     */
    public static function items(#[\SensitiveParameter] \Traversable $values, string $name): array
    {
        $items = [];
        $elementName = $values instanceof \SimpleXMLElement ? $values->getName() : null;

        try {
            foreach ($values as $key => $item) {
                $isOwnName = is_string($key) && $key !== $elementName;

                if ($isOwnName && !array_key_exists($key, $items)) {
                    $items[$key] = $item;
                } else {
                    $items[] = $item;
                }
            }
        } catch (\Exception|\Error $e) {
            // PHP says here, in no class of its own, that it cannot be read; one thrown by its own code names another file
            if ($e->getFile() !== __FILE__ || !in_array($e::class, [\Exception::class, \Error::class], true)) {
                throw $e;
            }

            throw new InvalidArgumentException(
                "\"{$name}\" holds a value of type " . get_debug_type($values) . ', which could not be read. A collection that gives its items once has none left after it was read: pass an array of them.',
            );
        }

        return $items;
    }
}
