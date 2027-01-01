<?php

declare(strict_types=1);

namespace Enlivy\Service\Organization;

use Enlivy\Collection;
use Enlivy\EnlivyObject;
use Enlivy\Service\AbstractService;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Service\Concern\HasIncludes;
use Enlivy\Util\RequestOptions;

class SettingService extends AbstractService
{
    use HasFilters;
    use HasIncludes;

    protected const string RESOURCE = 'settings';

    public const array USER_SETTING_INCLUDES = [
        'organization',
        'user',
    ];

    public const array AVAILABLE_FILTERS = [];

    /**
     * Get all organization settings as a key-value object.
     *
     * Unlike most list endpoints, settings returns a flat key-value structure
     * (not a paginated collection).
     *
     * @param array{
     *     limit?: int,
     *     page?: int,
     *     organization_id?: string|null,
     * } $params
     */
    public function list(array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $this->validateFilters($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /** @param array{organization_id?: string|null} $params */
    public function retrieve(string $key, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($key)}"), $params, $opts);
    }

    /**
     * Set one setting. The new value goes in `value`.
     *
     * @param array{value?: string|int|float|bool|array<mixed>|null, organization_id?: string|null} $params What to send:
     * - `value`: an array for six settings. `receipt_auto_issue_payment_methods`,
     *   `invoice_payment_reminder_days_before` and `enabled_focus_areas` take a list,
     *   `default_organization_bank_account_id_by_currency` and
     *   `stripe_sync_billing_schedules_bank_account_id_by_currency` the id of a bank account by currency, and
     *   `default_invoice_due_date_terms_by_payment_method` the terms by payment method. Every other setting takes one
     *   value, and null clears any
     */
    public function update(string $key, array $params, ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($key)}"), $params, $opts);
    }

    /** @param array{organization_id?: string|null} $params */
    public function delete(string $key, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('DELETE', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($key)}"), $params, $opts);
    }

    /**
     * @param array{organization_id?: string|null} $params
     * @return Collection<EnlivyObject>
     */
    public function listDefinitions(array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateFilters($params, []);
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->requestCollection('GET', $this->orgPath($orgId, self::RESOURCE . '/list-definitions'), $params, $opts);
    }

    /**
     * One setting as it stands for a particular user in this organization, rather than the
     * organization-wide value.
     *
     * @param array{include?: string|array<value-of<self::USER_SETTING_INCLUDES>>, organization_id?: string|null} $params
     */
    public function retrieveForUser(string $userId, string $key, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $this->validateIncludes($params, self::USER_SETTING_INCLUDES);
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', "/users/{$this->segment($userId)}/organizations/{$this->segment($orgId)}/settings/{$this->segment($key)}", $params, $opts);
    }
}
