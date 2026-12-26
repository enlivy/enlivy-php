<?php

declare(strict_types=1);

namespace Enlivy\Service\Organization\Accounting;

use Enlivy\Collection;
use Enlivy\EnlivyObject;
use Enlivy\Organization\AccountingEntry;
use Enlivy\Service\AbstractService;
use Enlivy\Service\Concern\HasEventTrails;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Service\Concern\HasIncludes;
use Enlivy\Util\RequestOptions;

/**
 * A proposed entry can still change; a posted one is fixed when its period closes, and is corrected by
 * `reverse()`.
 */
class AccountingEntryService extends AbstractService
{
    use HasEventTrails;
    use HasIncludes;
    use HasFilters;

    protected const string RESOURCE = 'accounting/entries';
    protected const ?string RESOURCE_CLASS = AccountingEntry::class;

    public const array AVAILABLE_INCLUDES = [
        'organization_accounting_journal',
        'organization_accounting_period',
        'lines',
        'reverses_organization_accounting_entry',
        'reversed_by_organization_accounting_entry',
    ];

    public const array AVAILABLE_FILTERS = [
        'status',
        'origin',
        'closing_kind',
        'document_number',
        'organization_accounting_journal_id',
        'organization_accounting_period_id',
        'organization_accounting_account_id',
        'entry_date_from',
        'entry_date_to',
    ];

    /**
     * @return Collection<AccountingEntry>
     */
    public function list(array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params);
        $this->validateFilters($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<AccountingEntry> */
        return $this->requestCollection('GET', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    public function retrieve(string $id, array $params = [], ?RequestOptions $opts = null): AccountingEntry
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var AccountingEntry */
        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$id}"), $params, $opts);
    }

    /**
     * `post` posts it in the same call. Send an idempotency key in the request options to retry safely.
     */
    public function create(array $params, ?RequestOptions $opts = null): AccountingEntry
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var AccountingEntry */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /**
     * The lines sent replace the lines stored.
     */
    public function update(string $id, array $params, ?RequestOptions $opts = null): AccountingEntry
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var AccountingEntry */
        return $this->request('PUT', $this->orgPath($orgId, self::RESOURCE . "/{$id}"), $params, $opts);
    }

    public function delete(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('DELETE', $this->orgPath($orgId, self::RESOURCE . "/{$id}"), $params, $opts, EnlivyObject::class);
    }

    public function post(string $id, array $params = [], ?RequestOptions $opts = null): AccountingEntry
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var AccountingEntry */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . "/{$id}/post"), $params, $opts);
    }

    /**
     * Take a posted entry back to proposed, while its period is open.
     */
    public function unpost(string $id, array $params = [], ?RequestOptions $opts = null): AccountingEntry
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var AccountingEntry */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . "/{$id}/unpost"), $params, $opts);
    }

    /**
     * Answers the reversal, a new entry. `reason` is required.
     */
    public function reverse(string $id, array $params, ?RequestOptions $opts = null): AccountingEntry
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var AccountingEntry */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . "/{$id}/reverse"), $params, $opts);
    }
}
