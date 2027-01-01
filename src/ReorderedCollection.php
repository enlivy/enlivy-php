<?php

declare(strict_types=1);

namespace Enlivy;

/**
 * The records of a `reorder()` with the positions they now hold. What matters of them is their order, so this list is
 * also read by position (`$stages[0]`) and as a plain array of rows.
 *
 * @template T of EnlivyObject
 * @extends Collection<T>
 */
final class ReorderedCollection extends Collection
{
    public function toArray(): array
    {
        return parent::toArray()['data'] ?? [];
    }

    public function offsetExists(mixed $offset): bool
    {
        return isset($this->getData()[$offset]) || parent::offsetExists($offset);
    }

    public function offsetGet(mixed $offset): mixed
    {
        return $this->getData()[$offset] ?? parent::offsetGet($offset);
    }
}
