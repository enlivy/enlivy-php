<?php

declare(strict_types=1);

namespace Enlivy\Service;

use Enlivy\Collection;
use Enlivy\EnlivyObject;
use Enlivy\Organization;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Service\Concern\HasIncludes;
use Enlivy\Util\RequestOptions;

class OrganizationService extends AbstractService
{
    use HasIncludes;
    use HasFilters;

    protected const ?string RESOURCE_CLASS = Organization::class;

    public const array AVAILABLE_INCLUDES = [
        'schema',
        'user_abilities',
        'own_organization_user_id',
        'settings',
        'deleted_by_user',
        'branding_icon',
        'branding_logo',
        'tenant_billing',
        'tenant_billing.credits',
        'tenant_billing.usage_stats',
        'tenant_billing.billing_schedule',
        'email_sending',
        'sms_sending',
    ];

    public const array AVAILABLE_FILTERS = [
        'created_at_from',
        'created_at_to',
        'updated_at_from',
        'updated_at_to',
        'created_at_from_strict',
        'created_at_to_strict',
        'updated_at_from_strict',
        'updated_at_to_strict',
    ];

    /**
     * @param array{
     *     deleted?: -1|0|1,
     *     ids?: array<string>,
     *     created_at_from?: string,
     *     created_at_to?: string,
     *     updated_at_from?: string,
     *     updated_at_to?: string,
     *     created_at_from_strict?: string,
     *     created_at_to_strict?: string,
     *     updated_at_from_strict?: string,
     *     updated_at_to_strict?: string,
     *     q_in?: string|array<string>,
     *     q?: string,
     *     limit?: int,
     *     page?: int,
     *     order_by?: string,
     *     order?: 'asc'|'desc',
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     * } $params
     * @return Collection<Organization>
     */
    public function list(array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params);
        $this->validateFilters($params);

        /** @var Collection<Organization> */
        return $this->requestCollection('GET', '/organizations', $params, $opts);
    }

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>} $params */
    public function retrieve(string $id, array $params = [], ?RequestOptions $opts = null): Organization
    {
        $this->validateIncludes($params);

        /** @var Organization */
        return $this->request('GET', "/organizations/{$this->segment($id)}", $params, $opts);
    }

    /**
     * @param array{
     *     country_code: string,
     *     name: string,
     *     type: string,
     *     slug?: string|null,
     *     address_city?: string,
     *     address_county?: string|null,
     *     timezone?: string|null,
     *     address_state?: string|null,
     *     address_iso_3166?: string|null,
     *     address_zip_code?: string,
     *     address_line_1?: string,
     *     address_line_2?: string|null,
     *     information?: array<string, mixed>,
     *     accounting_email_address?: string|null,
     *     accounting_contact_phone?: string|null,
     *     accounting_contact_phone_country_code?: string|null,
     *     locale?: string,
     *     locale_list?: array<string>,
     *     currency?: string,
     *     currency_list?: array<string>,
     *     organization_id?: string,
     *     branding_icon_organization_file_id?: string|null,
     *     branding_logo_organization_file_id?: string|null,
     *     branding_map?: array{primary_color?: string|null, secondary_color?: string|null}|null,
     *     user_portal_domain?: string|null,
     *     user_portal_domain_status?: 'pending'|'active'|'active_with_ssl'|'error'
     *         |\Enlivy\Enums\UserClientPortal\PortalDomainStatuses|null,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     * } $params In some cases:
     * - `locale` is required with `locale_list`, and one of `locale_list`
     * - `locale_list` is required with `locale`
     * - `currency` is required with `currency_list`, and one of `currency_list`
     * - `currency_list` is required with `currency`
     * - `address_iso_3166` is a subdivision of `country_code`
     */
    public function create(array $params, ?RequestOptions $opts = null): Organization
    {
        $this->validateIncludes($params);

        /** @var Organization */
        return $this->request('POST', '/organizations', $params, $opts);
    }

    /**
     * @param array{
     *     name?: string,
     *     slug?: string|null,
     *     type?: string,
     *     address_city?: string,
     *     address_county?: string|null,
     *     address_state?: string|null,
     *     address_iso_3166?: string|null,
     *     address_zip_code?: string,
     *     address_line_1?: string,
     *     address_line_2?: string|null,
     *     information?: array<string, mixed>,
     *     accounting_email_address?: string|null,
     *     accounting_contact_phone?: string|null,
     *     accounting_contact_phone_country_code?: string|null,
     *     locale?: string,
     *     locale_list?: array<string>,
     *     currency?: string,
     *     currency_list?: array<string>,
     *     organization_id?: string,
     *     country_code?: string,
     *     timezone?: string|null,
     *     branding_icon_organization_file_id?: string|null,
     *     branding_logo_organization_file_id?: string|null,
     *     branding_map?: array{primary_color?: string|null, secondary_color?: string|null}|null,
     *     user_portal_domain?: string|null,
     *     user_portal_domain_status?: 'pending'|'active'|'active_with_ssl'|'error'
     *         |\Enlivy\Enums\UserClientPortal\PortalDomainStatuses|null,
     *     feature_list?: array<string>|null,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     * } $params In some cases:
     * - `address_iso_3166` is a subdivision of `country_code`
     * - `locale` is one of `locale_list`
     * - `currency` is one of `currency_list`
     */
    public function update(string $id, array $params, ?RequestOptions $opts = null): Organization
    {
        $this->validateIncludes($params);

        /** @var Organization */
        return $this->request('PUT', "/organizations/{$this->segment($id)}", $params, $opts);
    }

    public function delete(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $this->validateIncludes($params);

        return $this->request('DELETE', "/organizations/{$this->segment($id)}", $params, $opts, EnlivyObject::class);
    }

    public function restore(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $this->validateIncludes($params);

        return $this->request('POST', "/organizations/restore/{$this->segment($id)}", $params, $opts, EnlivyObject::class);
    }

    /**
     * Returns a mirror organization whose outbound calls — charges, mail,
     * third-party services — are blocked rather than silently skipped.
     *
     * @param array{name: string} $params
     */
    public function createSandbox(string $id, array $params, ?RequestOptions $opts = null): Organization
    {
        /** @var Organization */
        return $this->request('POST', "/organizations/{$this->segment($id)}/sandboxes", $params, $opts);
    }

    /**
     * Counts and health for the organization's documents, banking and exchanges.
     *
     * `bank_transactions` reports `unbalanced` where it once reported
     * `partially_connected` and `danger`; the invoices section carries
     * `peppol_anaf_sync_status`, `peppol_anaf_sync_blocked_at` and
     * `peppol_anaf_sync_blocked_reason`, which stay null for an organization
     * that has never synced rather than collapsing to false.
     */
    public function summary(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $this->validateIncludes($params);

        return $this->request('GET', "/organizations/{$this->segment($id)}/summary", $params, $opts, EnlivyObject::class);
    }

    /**
     * Org-scoped discovery: capabilities, readiness, inventory and destinations
     * for the organization. Returns raw discovery data.
     */
    public function discovery(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        return $this->request('GET', "/organizations/{$this->segment($id)}/discovery", $params, $opts, EnlivyObject::class);
    }
}
