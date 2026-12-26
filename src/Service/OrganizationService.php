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
     * @return Collection<Organization>
     */
    public function list(array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params);
        $this->validateFilters($params);

        /** @var Collection<Organization> */
        return $this->requestCollection('GET', '/organizations', $params, $opts);
    }

    public function retrieve(string $id, array $params = [], ?RequestOptions $opts = null): Organization
    {
        $this->validateIncludes($params);

        /** @var Organization */
        return $this->request('GET', "/organizations/{$id}", $params, $opts);
    }

    public function create(array $params, ?RequestOptions $opts = null): Organization
    {
        $this->validateIncludes($params);

        /** @var Organization */
        return $this->request('POST', '/organizations', $params, $opts);
    }

    public function update(string $id, array $params, ?RequestOptions $opts = null): Organization
    {
        $this->validateIncludes($params);

        /** @var Organization */
        return $this->request('PUT', "/organizations/{$id}", $params, $opts);
    }

    public function delete(string $id, array $params = [], ?RequestOptions $opts = null): Organization
    {
        $this->validateIncludes($params);

        /** @var Organization */
        return $this->request('DELETE', "/organizations/{$id}", $params, $opts);
    }

    public function restore(string $id, array $params = [], ?RequestOptions $opts = null): Organization
    {
        $this->validateIncludes($params);

        /** @var Organization */
        return $this->request('POST', "/organizations/restore/{$id}", $params, $opts);
    }

    /**
     * Returns a mirror organization whose outbound calls — charges, mail,
     * third-party services — are blocked rather than silently skipped.
     */
    public function createSandbox(string $id, array $params, ?RequestOptions $opts = null): Organization
    {
        /** @var Organization */
        return $this->request('POST', "/organizations/{$id}/sandboxes", $params, $opts);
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

        return $this->request('GET', "/organizations/{$id}/summary", $params, $opts);
    }

    /**
     * Org-scoped discovery: capabilities, readiness, inventory and destinations
     * for the organization. Returns raw discovery data.
     */
    public function discovery(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        return $this->request('GET', "/organizations/{$id}/discovery", $params, $opts);
    }
}
