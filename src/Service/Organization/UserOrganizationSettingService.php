<?php

declare(strict_types=1);

namespace Enlivy\Service\Organization;

use Enlivy\EnlivyObject;
use Enlivy\Service\AbstractService;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Service\Concern\HasIncludes;
use Enlivy\Util\RequestOptions;

class UserOrganizationSettingService extends AbstractService
{
    use HasFilters;
    use HasIncludes;

    public const array AVAILABLE_INCLUDES = [
        'organization',
        'user',
    ];

    public const array AVAILABLE_FILTERS = [
        'keys',
    ];

    /**
     * @param array{
     *     limit?: int,
     *     page?: int,
     *     q_in?: string|array<string>,
     *     q?: string,
     *     keys?: array<string>,
     *     ids?: array<string>,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     * } $params In some cases:
     * - `ids` is refused with `keys`
     */
    public function retrieve(string $userId, string $orgId, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $this->validateIncludes($params);
        $this->validateFilters($params);

        return $this->request('GET', "/users/{$this->segment($userId)}/organizations/{$this->segment($orgId)}/settings", $params, $opts);
    }

    /**
     * Set one setting for this user within the organization. The new value goes in `value`.
     * Which emails a person receives is set with `organizationUsers->updateEmailNotifications()`.
     *
     * @param array{value: string, include?: string|array<value-of<self::AVAILABLE_INCLUDES>>} $params
     */
    public function update(string $userId, string $orgId, string $key, array $params, ?RequestOptions $opts = null): EnlivyObject
    {
        $this->validateIncludes($params);
        return $this->request('POST', "/users/{$this->segment($userId)}/organizations/{$this->segment($orgId)}/settings/{$this->segment($key)}", $params, $opts);
    }

    public function delete(string $userId, string $orgId, string $key, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        return $this->request('DELETE', "/users/{$this->segment($userId)}/organizations/{$this->segment($orgId)}/settings/{$this->segment($key)}", $params, $opts);
    }
}
