<?php

declare(strict_types=1);

namespace Enlivy;

use Enlivy\Exception\ApiException;

/**
 * Base class for all Enlivy API resources.
 *
 * Provides typed object support with automatic hydration from API responses.
 */
abstract class ApiResource extends EnlivyObject
{
    /**
     * The object type name as returned by the API.
     * Override in subclasses to enable automatic type mapping.
     */
    public const ?string OBJECT_NAME = null;

    /**
     * @internal
     *
     * @throws ApiException When the answer holds no record
     */
    public static function fromAnswer(mixed $record, ?ApiResponse $response = null): static
    {
        if (!is_array($record)) {
            throw ApiException::unexpectedAnswer('a record was asked for and it holds none', $response);
        }

        $id = $record['id'] ?? null;

        if ($id !== null && !is_string($id)) {
            throw ApiException::unexpectedAnswer('the id of a record is not a string', $response);
        }

        $resource = new static($id);
        $resource->refreshFrom($record);

        return $resource;
    }

    public function isDeleted(): bool
    {
        return ($this->values['deleted_at'] ?? null) !== null;
    }
}
