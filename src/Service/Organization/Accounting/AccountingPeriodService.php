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
     * @param array{
     *     ids?: string|array<string>,
     *     status?: 'open'|'closed'|\Enlivy\Enums\Accounting\PeriodStatuses,
     *     organization_accounting_fiscal_year_id?: string,
     *     limit?: int,
     *     page?: int,
     *     order_by?: string,
     *     order?: 'asc'|'desc',
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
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

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function retrieve(string $id, array $params = [], ?RequestOptions $opts = null): AccountingPeriod
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var AccountingPeriod */
        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts);
    }

    /**
     * Open the period `date` falls in, or answer it when it is open.
     *
     * @param array{
     *     date: string,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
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
     *
     * @param array{organization_id?: string|null} $params
     */
    public function prepare(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/prepare"), $params, $opts, EnlivyObject::class);
    }

    /**
     * What `prepare()` answers, read without writing.
     *
     * @param array{organization_id?: string|null} $params
     */
    public function worklist(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/worklist"), $params, $opts, EnlivyObject::class);
    }

    /**
     * Bounded: call again while `remaining` is not zero.
     *
     * @param array{organization_id?: string|null} $params
     */
    public function proposeEntries(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/propose-entries"), $params, $opts, EnlivyObject::class);
    }

    /** @param array{organization_id?: string|null} $params */
    public function proposeClosingEntries(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/propose-closing-entries"), $params, $opts, EnlivyObject::class);
    }

    /**
     * Bounded: call again while `remaining` is not zero.
     *
     * @param array{organization_id?: string|null} $params
     */
    public function postEntries(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/post-entries"), $params, $opts, EnlivyObject::class);
    }

    /**
     * Answers `holds` and each check. A failing check never stops a close.
     *
     * @param array{organization_id?: string|null} $params
     */
    public function checks(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/checks"), $params, $opts, EnlivyObject::class);
    }

    /**
     * The named accountant's act alone, see `accountants`.
     *
     * @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params
     */
    public function close(string $id, array $params = [], ?RequestOptions $opts = null): AccountingPeriod
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var AccountingPeriod */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/close"), $params, $opts);
    }

    /**
     * The named accountant's act, on the latest closed period only. `reason` is required.
     *
     * @param array{
     *     reason: string,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     */
    public function reopen(string $id, array $params, ?RequestOptions $opts = null): AccountingPeriod
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var AccountingPeriod */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/reopen"), $params, $opts);
    }

    /**
     * @param array{
     *     level?: 'synthetic'|'analytic'|'partner'|\Enlivy\Enums\Accounting\TrialBalanceLevels,
     *     form?: 'four_equalities'|'five_equalities'|\Enlivy\Enums\Accounting\TrialBalanceForms,
     *     locale?: 'da'|'de'|'en'|'fr'|'nl'|'ro',
     *     cursor?: string,
     *     limit?: int,
     *     organization_id?: string|null,
     * } $params
     */
    public function trialBalance(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/trial-balance"), $params, $opts, EnlivyObject::class);
    }

    /**
     * The register of receipts and payments, for books kept in single entry.
     *
     * @param array{organization_id?: string|null} $params
     */
    public function register(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/register"), $params, $opts, EnlivyObject::class);
    }

    /** @param array{organization_id?: string|null} $params */
    public function fiscalRegister(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/fiscal-register"), $params, $opts, EnlivyObject::class);
    }
}
