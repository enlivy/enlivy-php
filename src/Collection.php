<?php

declare(strict_types=1);

namespace Enlivy;

use Enlivy\Exception\ApiException;
use Enlivy\Exception\InvalidArgumentException;
use Enlivy\Util\RequestOptions;

/**
 * Represents a paginated API response.
 *
 * API format:
 * {
 *   "data": [...],
 *   "meta": {
 *     "pagination": {
 *       "total": 100,
 *       "count": 25,
 *       "per_page": 25,
 *       "current_page": 1,
 *       "total_pages": 4,
 *       "links": { "next": "...", "previous": "..." }
 *     }
 *   }
 * }
 *
 * @template T of EnlivyObject
 * @property list<T> $data
 * @property EnlivyObject|null $meta
 */
class Collection extends EnlivyObject
{
    private ?ApiRequestor $requestor = null;

    private string $requestMethod = 'GET';

    private string $requestPath = '';

    private ?array $requestParams = null;

    private ?RequestOptions $requestOpts = null;

    /** @var class-string<EnlivyObject>|null */
    private ?string $requestItemClass = null;

    private bool $hasLostItsClient = false;

    /**
     * Remember how this page was fetched so autoPagingIterator() can request
     * the following pages.
     *
     * @internal
     *
     * @param class-string<EnlivyObject>|null $itemClass
     */
    public function setRequestContext(
        ApiRequestor $requestor,
        string $method,
        string $path,
        ?array $params,
        ?RequestOptions $opts,
        ?string $itemClass,
    ): void {
        $this->requestor = $requestor;
        $this->requestMethod = $method;
        $this->requestPath = $path;
        $this->requestParams = $params;
        $this->requestOpts = $opts;
        $this->requestItemClass = $itemClass;
    }

    /**
     * @return \Generator<int, T>
     */
    public function autoPagingIterator(): \Generator
    {
        $page = $this;

        while (true) {
            foreach ($page->getData() as $item) {
                yield $item;
            }

            if (!$page->hasMore()) {
                return;
            }

            if ($this->hasLostItsClient) {
                throw new InvalidArgumentException(
                    'This list was unserialized, which does not keep its client. List it again from a client to read the pages after this one.',
                );
            }

            if ($this->requestor === null) {
                return;
            }

            $params = $this->requestParams ?? [];
            $pageRead = $page->getCurrentPage();
            $params['page'] = $pageRead + 1;

            /** @var Collection<T> $page */
            $page = $this->requestor->requestCollection(
                $this->requestMethod,
                $this->requestPath,
                $params,
                $this->requestOpts,
                $this->requestItemClass,
            );

            if ($page->getPagination() !== null && $page->getCurrentPage() <= $pageRead) {
                throw ApiException::unexpectedAnswer('the next page was asked for and it answered one already read');
            }
        }
    }

    public function __serialize(): array
    {
        return [
            'values' => $this->values,
            'last_response' => $this->lastResponse,
        ];
    }

    public function __unserialize(#[\SensitiveParameter] array $data): void
    {
        // A list serialized by an earlier release names its properties as PHP mangles them
        $this->values = $data['values'] ?? $data["\0*\0values"] ?? [];
        $this->lastResponse = $data['last_response'] ?? null;
        $this->hasLostItsClient = true;
    }

    /**
     * @internal
     *
     * @template TItem of EnlivyObject
     * @param array<string, mixed> $data The raw API response
     * @param class-string<TItem>|null $itemClass The class to use for items in the data array
     */
    public function refreshFromWithClass(array $data, ?string $itemClass = null, ?ApiResponse $response = null): void
    {
        $holdsNoList = isset($data['data']) ? !is_array($data['data']) : ($response !== null && $response->json !== null);

        if ($holdsNoList) {
            throw ApiException::unexpectedAnswer('a list was asked for and it holds none', $response);
        }

        $this->values = [];

        foreach ($data as $key => $value) {
            $holdsRecords = $key === 'data' && is_array($value);

            $this->values[$key] = $holdsRecords && $itemClass !== null
                ? array_map(static fn(mixed $item): EnlivyObject => self::record($item, $itemClass, $response), $value)
                : self::convertValue($value);
        }
    }

    /**
     * @template TItem of EnlivyObject
     * @param class-string<TItem> $itemClass
     */
    private static function record(mixed $item, string $itemClass, ?ApiResponse $response): EnlivyObject
    {
        if ($item instanceof EnlivyObject) {
            return $item;
        }

        if (!is_array($item)) {
            throw ApiException::unexpectedAnswer('a list of records was asked for and a row holds none', $response);
        }

        if (is_subclass_of($itemClass, ApiResource::class)) {
            return $itemClass::fromAnswer($item, $response);
        }

        $record = new $itemClass(is_string($item['id'] ?? null) ? $item['id'] : null);
        $record->refreshFrom($item);

        return $record;
    }

    /**
     * @return list<T>
     */
    public function getData(): array
    {
        return $this->values['data'] ?? [];
    }

    /**
     * The response `meta` block. Endpoints put facet counts and navigation summaries here,
     * beside the pagination this class already reads.
     */
    public function getMeta(): ?EnlivyObject
    {
        /** @var EnlivyObject|null */
        return $this->values['meta'] ?? null;
    }

    public function getPagination(): ?EnlivyObject
    {
        /** @var EnlivyObject|null $meta */
        $meta = $this->values['meta'] ?? null;

        if ($meta === null) {
            return null;
        }

        /** @var EnlivyObject|null */
        return $meta['pagination'] ?? null;
    }

    public function hasMore(): bool
    {
        $pagination = $this->getPagination();

        if ($pagination === null) {
            return false;
        }

        /** @var int $currentPage */
        $currentPage = $pagination['current_page'] ?? 1;
        /** @var int $totalPages */
        $totalPages = $pagination['total_pages'] ?? 1;

        return $currentPage < $totalPages;
    }

    public function getTotalCount(): int
    {
        $pagination = $this->getPagination();

        if ($pagination === null) {
            return $this->count();
        }

        return (int) ($pagination['total'] ?? 0);
    }

    public function getCurrentPage(): int
    {
        return (int) ($this->getPagination()['current_page'] ?? 1);
    }

    public function getPerPage(): int
    {
        $pagination = $this->getPagination();

        if ($pagination === null) {
            return $this->count();
        }

        return (int) ($pagination['per_page'] ?? 25);
    }

    public function getTotalPages(): int
    {
        return (int) ($this->getPagination()['total_pages'] ?? 1);
    }

    public function count(): int
    {
        return count($this->getData());
    }

    /**
     * @return \ArrayIterator<int, T>
     */
    public function getIterator(): \ArrayIterator
    {
        return new \ArrayIterator($this->getData());
    }

    public function isEmpty(): bool
    {
        return $this->count() === 0;
    }

    /**
     * @return T|null
     */
    public function first(): ?EnlivyObject
    {
        $data = $this->getData();

        return $data[0] ?? null;
    }

    /**
     * @return T|null
     */
    public function last(): ?EnlivyObject
    {
        $data = $this->getData();

        if (empty($data)) {
            return null;
        }

        return $data[count($data) - 1];
    }
}
