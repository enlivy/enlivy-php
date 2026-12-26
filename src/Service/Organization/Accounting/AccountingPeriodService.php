<?php

declare(strict_types=1);

namespace Enlivy\Service\Organization\Accounting;

use Enlivy\Collection;
use Enlivy\EnlivyObject;
use Enlivy\Organization\AccountingPeriod;
use Enlivy\Service\AbstractService;
use Enlivy\Service\Concern\HasEventTrails;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Service\Concern\HasIncludes;
use Enlivy\Util\RequestOptions;

/**
 * A month of the books, in the order `prepare()`, `postEntries()`, `prepare()`, `postEntries()`, `close()`.
 */
class AccountingPeriodService extends AbstractService
{
    use HasEventTrails;
    use HasIncludes;
    use HasFilters;

    protected const string RESOURCE = 'accounting/periods';
    protected const ?string RESOURCE_CLASS = AccountingPeriod::class;

    public const array AVAILABLE_INCLUDES = [
        'organization_accounting_fiscal_year',
        'sign_offs',
    ];

    public const array AVAILABLE_FILTERS = [
        'status',
        'organization_accounting_fiscal_year_id',
    ];

    /**
     * @return Collection<AccountingPeriod>
     */
    public function list(array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params);
        $this->validateFilters($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<AccountingPeriod> */
        return $this->requestCollection('GET', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    public function retrieve(string $id, array $params = [], ?RequestOptions $opts = null): AccountingPeriod
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var AccountingPeriod */
        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$id}"), $params, $opts);
    }

    /**
     * Open the period `date` falls in, or answer it when it is open.
     */
    public function create(array $params, ?RequestOptions $opts = null): AccountingPeriod
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var AccountingPeriod */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /**
     * Propose what the period's documents and closings give and answer its worklist. Never posts and never closes.
     */
    public function prepare(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . "/{$id}/prepare"), $params, $opts, EnlivyObject::class);
    }

    /**
     * What `prepare()` answers, read without writing.
     */
    public function worklist(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$id}/worklist"), $params, $opts, EnlivyObject::class);
    }

    /**
     * Bounded: call again while `remaining` is not zero.
     */
    public function proposeEntries(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . "/{$id}/propose-entries"), $params, $opts, EnlivyObject::class);
    }

    public function proposeClosingEntries(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . "/{$id}/propose-closing-entries"), $params, $opts, EnlivyObject::class);
    }

    /**
     * Bounded: call again while `remaining` is not zero.
     */
    public function postEntries(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . "/{$id}/post-entries"), $params, $opts, EnlivyObject::class);
    }

    /**
     * Answers `holds` and each check. A failing check never stops a close.
     */
    public function checks(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$id}/checks"), $params, $opts, EnlivyObject::class);
    }

    /**
     * The named accountant's act alone, see `accountants`.
     */
    public function close(string $id, array $params = [], ?RequestOptions $opts = null): AccountingPeriod
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var AccountingPeriod */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . "/{$id}/close"), $params, $opts);
    }

    /**
     * The named accountant's act, on the latest closed period only. `reason` is required.
     */
    public function reopen(string $id, array $params, ?RequestOptions $opts = null): AccountingPeriod
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var AccountingPeriod */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . "/{$id}/reopen"), $params, $opts);
    }

    public function trialBalance(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$id}/trial-balance"), $params, $opts, EnlivyObject::class);
    }

    /**
     * The register of receipts and payments, for books kept in single entry.
     */
    public function register(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$id}/register"), $params, $opts, EnlivyObject::class);
    }

    public function fiscalRegister(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$id}/fiscal-register"), $params, $opts, EnlivyObject::class);
    }
}
