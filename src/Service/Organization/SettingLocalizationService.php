<?php

declare(strict_types=1);

namespace Enlivy\Service\Organization;

use Enlivy\EnlivyObject;
use Enlivy\Service\AbstractService;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Util\RequestOptions;

/**
 * Service for reading and writing per-organization setting localizations.
 *
 * A slot is addressed by a `{group}/{key}` pair and holds a language map. It is
 * not a record resource — reads and writes return the raw value map.
 */
class SettingLocalizationService extends AbstractService
{
    use HasFilters;

    protected const string RESOURCE = 'setting-localizations';

    public const array AVAILABLE_FILTERS = [
        'group',
    ];

    /**
     * All localization slots, keyed by group then key. Pass `group` to narrow
     * to a single group.
     *
     * @param array{group?: string, organization_id?: string|null} $params
     */
    public function list(array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $this->validateFilters($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /** @param array{organization_id?: string|null} $params */
    public function retrieve(string $group, string $key, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);
        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($group)}/{$this->segment($key)}"), $params, $opts);
    }

    /**
     * Create or replace a slot. Pass the language map under `value`; send an
     * empty or null `value` to clear it.
     *
     * @param array{value?: array<string, mixed>|null, organization_id?: string|null} $params
     */
    public function set(string $group, string $key, array $params, ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($group)}/{$this->segment($key)}"), $params, $opts);
    }

    /** @param array{organization_id?: string|null} $params */
    public function delete(string $group, string $key, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);
        return $this->request('DELETE', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($group)}/{$this->segment($key)}"), $params, $opts);
    }
}
