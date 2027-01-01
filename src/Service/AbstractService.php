<?php

declare(strict_types=1);

namespace Enlivy\Service;

use Enlivy\ApiResource;
use Enlivy\Collection;
use Enlivy\DownloadedFile;
use Enlivy\EnlivyClientInterface;
use Enlivy\EnlivyObject;
use Enlivy\Exception\InvalidArgumentException;
use Enlivy\Util\RequestOptions;
use Enlivy\Util\Suggestion;

/**
 * @internal
 */
abstract class AbstractService
{
    /**
     * The resource class this service works with.
     * Override in subclasses to enable automatic type casting.
     *
     * @var class-string<ApiResource>|null
     */
    protected const ?string RESOURCE_CLASS = null;

    public function __construct(
        protected readonly EnlivyClientInterface $client,
    ) {}

    /**
     * @param array<int, mixed> $arguments
     *
     * @throws \Error Always, as PHP does for a method that is not there, with the one that was meant
     */
    public function __call(string $name, array $arguments): never
    {
        throw new \Error('Call to undefined method ' . static::class . "::{$name}()" . Suggestion::ofMethod($name, $this));
    }

    /**
     * Resolve the organization ID from params, opts, or client default.
     * Removes organization_id from $params if present (it's a routing concern, not a query param).
     */
    protected function resolveOrganizationId(?array &$params = null, ?RequestOptions $opts = null): string
    {
        $orgId = null;

        if ($params !== null) {
            $orgId = $params['organization_id'] ?? null;
            unset($params['organization_id']);
        }

        $orgId ??= $opts?->organizationId;
        $orgId ??= $this->client->getOrganizationId();

        if ($orgId === null) {
            throw new InvalidArgumentException(
                'organization_id is required. Set it on the client or pass it per-request.',
            );
        }

        return $orgId;
    }

    protected function orgPath(string $orgId, string $resource): string
    {
        return "/organizations/{$this->segment($orgId)}/{$resource}";
    }

    /**
     * Every value written into a path goes through here, so none can change which path is called. What a path segment
     * may not hold is percent-encoded; what is already encoded stays as it is.
     *
     * @throws InvalidArgumentException When it is empty, `.` or `..`, or holds, plain or encoded, what would end or
     *     leave the segment
     */
    protected function segment(string $value): string
    {
        $decoded = rawurldecode($value);

        $namesNoRecord = in_array($decoded, ['', '.', '..'], true);
        $leavesSegment = preg_match('/ |%(?![0-9A-Fa-f]{2})/', $value) === 1
            || preg_match('~[/\\\\?#\x00-\x1F\x7F]|%[0-9A-Fa-f]{2}~', $decoded) === 1;

        if ($namesNoRecord || $leavesSegment) {
            throw new InvalidArgumentException(
                $value === ''
                    ? 'An id is empty, so the call would reach another path.'
                    : 'An id is "." or "..", or holds a slash, a backslash, "?", "#", a space, a control character or a "%" that encodes nothing, so the call could reach another path.',
            );
        }

        return (string) preg_replace_callback(
            "/[^A-Za-z0-9_.~:@!$&'()*+,;=%-]/",
            static fn(array $byte): string => rawurlencode($byte[0]),
            $value,
        );
    }

    /**
     * @template T of EnlivyObject
     * @param class-string<T>|null $resourceClass Override the default resource class
     * @param bool $isRepeatable False for a GET that acts: sent again after a lost connection, it could act twice
     * @return T|EnlivyObject
     */
    protected function request(
        string $method,
        string $path,
        #[\SensitiveParameter] ?array $params = null,
        ?RequestOptions $opts = null,
        ?string $resourceClass = null,
        bool $isRepeatable = true,
    ): EnlivyObject {
        $response = $this->client->getRequestor()->request($method, $path, $params, $opts, $isRepeatable);

        $data = $response->json['data'] ?? $response->json ?? [];

        $class = $resourceClass ?? static::RESOURCE_CLASS;

        if ($class !== null && is_subclass_of($class, ApiResource::class)) {
            $obj = $class::fromAnswer($data, $response);
        } else {
            // One value, such as a setting's, is read as `data`
            $obj = EnlivyObject::constructFrom(is_array($data) ? $data : ($response->json ?? []));
        }

        $obj->setLastResponse($response);

        return $obj;
    }

    /**
     * @template T of EnlivyObject
     * @param class-string<T>|null $resourceClass The class for items in the collection
     * @return Collection<T>
     */
    protected function requestCollection(
        string $method,
        string $path,
        #[\SensitiveParameter] ?array $params = null,
        ?RequestOptions $opts = null,
        ?string $resourceClass = null,
    ): Collection {
        $class = $resourceClass ?? static::RESOURCE_CLASS;

        /** @var Collection<T> */
        return $this->client->getRequestor()->requestCollection($method, $path, $params, $opts, $class);
    }

    protected function requestRaw(
        string $method,
        string $path,
        #[\SensitiveParameter] ?array $params = null,
        ?RequestOptions $opts = null,
    ): DownloadedFile {
        return $this->client->getRequestor()->requestRaw($method, $path, $params, $opts);
    }
}
