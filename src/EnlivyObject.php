<?php

declare(strict_types=1);

namespace Enlivy;

use Enlivy\Util\ObjectTypes;
use Enlivy\Util\Util;

/**
 * A record, or a map inside one such as `name_lang_map`. It is read by property or by key, looped over and counted as
 * the values it holds. A map with nothing in it arrives as an empty array.
 *
 * @implements \ArrayAccess<int|string, mixed>
 * @implements \IteratorAggregate<int|string, mixed>
 */
class EnlivyObject implements \ArrayAccess, \Countable, \IteratorAggregate, \JsonSerializable
{
    protected array $values = [];
    protected ?ApiResponse $lastResponse = null;

    final public function __construct(?string $id = null)
    {
        if ($id !== null) {
            $this->values['id'] = $id;
        }
    }

    /**
     * If the data contains an 'object' field that maps to a known resource type,
     * the appropriate typed class will be instantiated instead of EnlivyObject.
     *
     * @internal
     *
     * @return static|self
     */
    public static function constructFrom(array $data): self
    {
        // A nested map may use `id` or `object` as a key of its own, such as a schema's fields
        $id = is_string($data['id'] ?? null) ? $data['id'] : null;
        $objectType = $data['object'] ?? null;

        if (is_string($objectType)) {
            $class = ObjectTypes::getClass($objectType);

            if ($class !== null) {
                $obj = new $class($id);
                $obj->refreshFrom($data);

                /** @var static */
                return $obj;
            }
        }

        $obj = new static($id);
        $obj->refreshFrom($data);

        return $obj;
    }

    /**
     * @internal
     */
    public function refreshFrom(array $data): void
    {
        $this->values = [];

        foreach ($data as $key => $value) {
            $this->values[$key] = self::convertValue($value);
        }
    }

    /** A nested record comes through `constructFrom`, which reads its `object` field. */
    protected static function convertValue(mixed $value): mixed
    {
        if (!is_array($value)) {
            return $value;
        }

        if (Util::isAssociativeArray($value)) {
            return EnlivyObject::constructFrom($value);
        }

        $items = [];

        foreach ($value as $key => $item) {
            $items[$key] = is_array($item) ? EnlivyObject::constructFrom($item) : $item;
        }

        return $items;
    }

    public function __get(string $name): mixed
    {
        return $this->values[$name] ?? null;
    }

    public function __set(string $name, mixed $value): void
    {
        $this->values[$name] = $value;
    }

    public function __isset(string $name): bool
    {
        return isset($this->values[$name]);
    }

    public function __unset(string $name): void
    {
        unset($this->values[$name]);
    }

    public function toArray(): array
    {
        $result = [];

        foreach ($this->values as $key => $value) {
            $result[$key] = is_array($value) ? array_map(self::plain(...), $value) : self::plain($value);
        }

        return $result;
    }

    private static function plain(mixed $value): mixed
    {
        if ($value instanceof self) {
            return $value->toArray();
        }

        return $value;
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }

    /**
     * The raw response this object was hydrated from. Reach for it to read data
     * the endpoint returns alongside `data` — e.g. the `meta` an inline first
     * charge attaches to a created billing schedule, or a response header.
     */
    public function lastResponse(): ?ApiResponse
    {
        return $this->lastResponse;
    }

    /**
     * @internal
     */
    public function setLastResponse(ApiResponse $response): void
    {
        $this->lastResponse = $response;
    }

    /** A record kept in a cache by an earlier release holds a property this one no longer has. */
    public function __unserialize(array $data): void
    {
        $this->values = $data["\0*\0values"] ?? [];
        $this->lastResponse = $data["\0*\0lastResponse"] ?? null;
    }

    /**
     * @return \Traversable<int|string, mixed>
     */
    public function getIterator(): \Traversable
    {
        return new \ArrayIterator($this->values);
    }

    public function count(): int
    {
        return count($this->values);
    }

    // ArrayAccess

    public function offsetExists(mixed $offset): bool
    {
        return isset($this->values[$offset]);
    }

    public function offsetGet(mixed $offset): mixed
    {
        return $this->values[$offset] ?? null;
    }

    public function offsetSet(mixed $offset, mixed $value): void
    {
        $this->__set((string) $offset, $value);
    }

    public function offsetUnset(mixed $offset): void
    {
        $this->__unset((string) $offset);
    }
}
