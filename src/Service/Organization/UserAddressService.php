<?php

declare(strict_types=1);

namespace Enlivy\Service\Organization;

use Enlivy\Collection;
use Enlivy\EnlivyObject;
use Enlivy\Organization\UserAddress;
use Enlivy\Service\AbstractService;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Service\Concern\HasIncludes;
use Enlivy\Util\RequestOptions;

class UserAddressService extends AbstractService
{
    use HasIncludes;
    use HasFilters;

    protected const ?string RESOURCE_CLASS = UserAddress::class;

    public const array AVAILABLE_INCLUDES = [
        'organization',
        'organization_user',
        'deleted_by_user',
    ];

    public const array AVAILABLE_FILTERS = [];

    /**
     * @param array{
     *     deleted?: -1|0|1,
     *     ids?: string|array<string>,
     *     limit?: int,
     *     page?: int,
     *     order_by?: string,
     *     order?: 'asc'|'desc',
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     * @return Collection<UserAddress>
     */
    public function list(string $userId, array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params);
        $this->validateFilters($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<UserAddress> */
        return $this->requestCollection('GET', $this->orgPath($orgId, "users/{$this->segment($userId)}/addresses"), $params, $opts);
    }

    /**
     * @param array{
     *     country_code: string,
     *     name?: string|null,
     *     address_city?: string|null,
     *     address_county?: string|null,
     *     address_state?: string|null,
     *     address_iso_3166?: string|null,
     *     address_line_1?: string|null,
     *     address_line_2?: string|null,
     *     address_zip_code?: string|null,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params In some cases:
     * - `address_iso_3166` is a subdivision of `country_code`
     */
    public function create(string $userId, array $params, ?RequestOptions $opts = null): UserAddress
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var UserAddress */
        return $this->request('POST', $this->orgPath($orgId, "users/{$this->segment($userId)}/addresses"), $params, $opts);
    }

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function retrieve(string $userId, string $addressId, array $params = [], ?RequestOptions $opts = null): UserAddress
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var UserAddress */
        return $this->request('GET', $this->orgPath($orgId, "users/{$this->segment($userId)}/addresses/{$this->segment($addressId)}"), $params, $opts);
    }

    /**
     * @param array{
     *     country_code?: string,
     *     name?: string|null,
     *     address_city?: string|null,
     *     address_county?: string|null,
     *     address_state?: string|null,
     *     address_iso_3166?: string|null,
     *     address_line_1?: string|null,
     *     address_line_2?: string|null,
     *     address_zip_code?: string|null,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params In some cases:
     * - `address_iso_3166` is a subdivision of `country_code`
     */
    public function update(string $userId, string $addressId, array $params, ?RequestOptions $opts = null): UserAddress
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var UserAddress */
        return $this->request('PUT', $this->orgPath($orgId, "users/{$this->segment($userId)}/addresses/{$this->segment($addressId)}"), $params, $opts);
    }

    /** @param array{organization_id?: string|null} $params */
    public function delete(string $userId, string $addressId, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('DELETE', $this->orgPath($orgId, "users/{$this->segment($userId)}/addresses/{$this->segment($addressId)}"), $params, $opts, EnlivyObject::class);
    }

    /** @param array{organization_id?: string|null} $params */
    public function restore(string $userId, string $addressId, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('POST', $this->orgPath($orgId, "users/{$this->segment($userId)}/addresses/restore/{$this->segment($addressId)}"), $params, $opts, EnlivyObject::class);
    }
}
