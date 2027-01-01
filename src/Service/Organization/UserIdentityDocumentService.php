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
     * @param array{
     *     deleted?: -1|0|1,
     *     ids?: string|array<string>,
     *     kind?: 'national_identifier'|'identity_card'|'passport'|\Enlivy\Enums\User\IdentityDocumentKinds,
     *     country_code?: string,
     *     is_current?: bool,
     *     limit?: int,
     *     page?: int,
     *     order_by?: string,
     *     order?: 'asc'|'desc',
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     * @return Collection<UserIdentityDocument>
     */
    public function list(string $userId, array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params);
        $this->validateFilters($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<UserIdentityDocument> */
        return $this->requestCollection('GET', $this->orgPath($orgId, "users/{$this->segment($userId)}/identity-documents"), $params, $opts);
    }

    /**
     * Answers `201` with a new document, or `200` with the current one when it already holds the values sent.
     *
     * @param array{
     *     kind: 'national_identifier'|'identity_card'|'passport'|\Enlivy\Enums\User\IdentityDocumentKinds,
     *     country_code: string,
     *     information: array<string, mixed>,
     *     issued_on?: string|null,
     *     expiration_date?: string|null,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params In some cases:
     * - `country_code` is a country that has the kind
     * - `information` is the keys of the kind in the country
     * - `issued_on` and `expiration_date` are refused when `kind` is `national_identifier`
     */
    public function create(string $userId, array $params, ?RequestOptions $opts = null): UserIdentityDocument
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var UserIdentityDocument */
        return $this->request('POST', $this->orgPath($orgId, "users/{$this->segment($userId)}/identity-documents"), $params, $opts);
    }

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function retrieve(string $userId, string $documentId, array $params = [], ?RequestOptions $opts = null): UserIdentityDocument
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var UserIdentityDocument */
        return $this->request('GET', $this->orgPath($orgId, "users/{$this->segment($userId)}/identity-documents/{$this->segment($documentId)}"), $params, $opts);
    }

    /**
     * Corrects the document in place; `kind` and `country_code` cannot change.
     *
     * @param array{
     *     information?: array<string, mixed>,
     *     issued_on?: string|null,
     *     expiration_date?: string|null,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params In some cases:
     * - `issued_on` and `expiration_date` are refused for a `national_identifier`
     */
    public function update(string $userId, string $documentId, array $params, ?RequestOptions $opts = null): UserIdentityDocument
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var UserIdentityDocument */
        return $this->request('PUT', $this->orgPath($orgId, "users/{$this->segment($userId)}/identity-documents/{$this->segment($documentId)}"), $params, $opts);
    }

    /** @param array{organization_id?: string|null} $params */
    public function delete(string $userId, string $documentId, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('DELETE', $this->orgPath($orgId, "users/{$this->segment($userId)}/identity-documents/{$this->segment($documentId)}"), $params, $opts, EnlivyObject::class);
    }

    /** @param array{organization_id?: string|null} $params */
    public function restore(string $userId, string $documentId, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('POST', $this->orgPath($orgId, "users/{$this->segment($userId)}/identity-documents/restore/{$this->segment($documentId)}"), $params, $opts, EnlivyObject::class);
    }
}
