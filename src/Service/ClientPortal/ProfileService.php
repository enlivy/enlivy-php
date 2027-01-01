<?php

declare(strict_types=1);

namespace Enlivy\Service\ClientPortal;

use Enlivy\Collection;
use Enlivy\EnlivyObject;
use Enlivy\Organization\UserIdentityDocument;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Service\Concern\HasIncludes;
use Enlivy\Util\RequestOptions;

class ProfileService extends AbstractPortalService
{
    use HasFilters;
    use HasIncludes;

    public const array AVAILABLE_INCLUDES = [
        'organization',
        'user_role',
        'deleted_by_user',
        'tag_ids',
        'primary_bank_account',
        'bank_accounts',
        'identity_documents',
    ];

    public const array IDENTITY_DOCUMENT_FILTERS = [
        'kind',
        'country_code',
        'is_current',
    ];

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function retrieve(array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->portalPath($orgId, 'profile'), $params, $opts);
    }

    /**
     * @param array{
     *     name?: string,
     *     first_name?: string,
     *     last_name?: string,
     *     phone_number?: string,
     *     phone_number_country_code?: string|null,
     *     country_code?: string|null,
     *     address_line_1?: string,
     *     address_line_2?: string|null,
     *     address_city?: string,
     *     address_county?: string,
     *     address_state?: string,
     *     address_iso_3166?: string|null,
     *     address_zip_code?: string|null,
     *     organization_type?: string|null,
     *     organization_information?: array<string, mixed>,
     *     birthdate?: string|null,
     *     birthplace?: string|null,
     *     citizenship?: string|null,
     *     billing_type?: 'person'|'company'|null,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params In some cases:
     * - `address_iso_3166` is a subdivision of `country_code`
     */
    public function update(array $params, ?RequestOptions $opts = null): EnlivyObject
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('PUT', $this->portalPath($orgId, 'profile'), $params, $opts);
    }

    /** @param array{organization_id?: string|null} $params */
    public function billingReadiness(array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->portalPath($orgId, 'profile/billing-readiness'), $params, $opts);
    }

    /**
     * @param array{
     *     ids?: string|array<string>,
     *     kind?: 'national_identifier'|'identity_card'|'passport'|\Enlivy\Enums\User\IdentityDocumentKinds,
     *     country_code?: string,
     *     is_current?: bool,
     *     limit?: int,
     *     page?: int,
     *     organization_id?: string|null,
     * } $params
     * @return Collection<UserIdentityDocument>
     */
    public function identityDocuments(array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateFilters($params, self::IDENTITY_DOCUMENT_FILTERS);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<UserIdentityDocument> */
        return $this->requestCollection('GET', $this->portalPath($orgId, 'profile/identity-documents'), $params, $opts, UserIdentityDocument::class);
    }

    /**
     * A correction is a new document; the portal neither edits nor removes one.
     *
     * @param array{
     *     kind: 'national_identifier'|'identity_card'|'passport'|\Enlivy\Enums\User\IdentityDocumentKinds,
     *     country_code: string,
     *     information: array<string, mixed>,
     *     issued_on?: string|null,
     *     expiration_date?: string|null,
     *     organization_id?: string|null,
     * } $params In some cases:
     * - `country_code` is a country that has the kind
     * - `information` is the keys of the kind in the country
     * - `issued_on` and `expiration_date` are refused when `kind` is `national_identifier`
     */
    public function createIdentityDocument(array $params, ?RequestOptions $opts = null): UserIdentityDocument
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var UserIdentityDocument */
        return $this->request('POST', $this->portalPath($orgId, 'profile/identity-documents'), $params, $opts, UserIdentityDocument::class);
    }

    /**
     * What the portal should show this customer: which sections have anything in them.
     *
     * @param array{organization_id?: string|null} $params
     */
    public function overview(array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->portalPath($orgId, 'overview'), $params, $opts);
    }
}
