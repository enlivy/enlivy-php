<?php

declare(strict_types=1);

namespace Enlivy\Service\Organization;

use Enlivy\Collection;
use Enlivy\EnlivyObject;
use Enlivy\Organization\UserIdentityDocument;
use Enlivy\Service\AbstractService;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Service\Concern\HasIncludes;
use Enlivy\Util\RequestOptions;

class UserIdentityDocumentService extends AbstractService
{
    use HasIncludes;
    use HasFilters;

    protected const ?string RESOURCE_CLASS = UserIdentityDocument::class;

    public const array AVAILABLE_INCLUDES = [
        'organization_user',
    ];

    public const array AVAILABLE_FILTERS = [
        'kind',
        'country_code',
        'is_current',
    ];

    /**
     * @return Collection<UserIdentityDocument>
     */
    public function list(string $userId, array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params);
        $this->validateFilters($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<UserIdentityDocument> */
        return $this->requestCollection('GET', $this->orgPath($orgId, "users/{$userId}/identity-documents"), $params, $opts);
    }

    /**
     * Answers `201` with a new document, or `200` with the current one when it already holds the values sent.
     */
    public function create(string $userId, array $params, ?RequestOptions $opts = null): UserIdentityDocument
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var UserIdentityDocument */
        return $this->request('POST', $this->orgPath($orgId, "users/{$userId}/identity-documents"), $params, $opts);
    }

    public function retrieve(string $userId, string $documentId, array $params = [], ?RequestOptions $opts = null): UserIdentityDocument
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var UserIdentityDocument */
        return $this->request('GET', $this->orgPath($orgId, "users/{$userId}/identity-documents/{$documentId}"), $params, $opts);
    }

    /**
     * Corrects the document in place; `kind` and `country_code` cannot change.
     */
    public function update(string $userId, string $documentId, array $params, ?RequestOptions $opts = null): UserIdentityDocument
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var UserIdentityDocument */
        return $this->request('PUT', $this->orgPath($orgId, "users/{$userId}/identity-documents/{$documentId}"), $params, $opts);
    }

    public function delete(string $userId, string $documentId, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('DELETE', $this->orgPath($orgId, "users/{$userId}/identity-documents/{$documentId}"), $params, $opts, EnlivyObject::class);
    }

    public function restore(string $userId, string $documentId, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('POST', $this->orgPath($orgId, "users/{$userId}/identity-documents/restore/{$documentId}"), $params, $opts, EnlivyObject::class);
    }
}
