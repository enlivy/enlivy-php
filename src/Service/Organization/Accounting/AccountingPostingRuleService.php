<?php

declare(strict_types=1);

namespace Enlivy\Service\Organization\Accounting;

use Enlivy\Collection;
use Enlivy\EnlivyObject;
use Enlivy\Organization\AccountingPostingRule;
use Enlivy\Service\AbstractService;
use Enlivy\Service\Concern\HasEventTrails;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Service\Concern\HasIncludes;
use Enlivy\Util\RequestOptions;

/**
 * Which account a record is posted to.
 */
class AccountingPostingRuleService extends AbstractService
{
    use HasEventTrails;
    use HasIncludes;
    use HasFilters;

    protected const string RESOURCE = 'accounting/posting-rules';
    protected const ?string RESOURCE_CLASS = AccountingPostingRule::class;

    public const array AVAILABLE_INCLUDES = [
        'organization',
        'organization_accounting_account',
    ];

    public const array AVAILABLE_FILTERS = [
        'subject_type',
        'role',
    ];

    /**
     * @param array{
     *     ids?: string|array<string>,
     *     subject_type?: 'bank_account'|'bank_transaction_cost_type'|'user'|\Enlivy\Enums\Accounting\PostingRuleSubjects,
     *     role?: value-of<\Enlivy\Enums\Accounting\PostingRoles>|\Enlivy\Enums\Accounting\PostingRoles,
     *     limit?: int,
     *     page?: int,
     *     order_by?: string,
     *     order?: 'asc'|'desc',
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     * @return Collection<AccountingPostingRule>
     */
    public function list(array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params);
        $this->validateFilters($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<AccountingPostingRule> */
        return $this->requestCollection('GET', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /**
     * Naming a record and role again changes the rule already there.
     *
     * @param array{
     *     subject_type: 'bank_account'|'bank_transaction_cost_type'|'user'|\Enlivy\Enums\Accounting\PostingRuleSubjects,
     *     subject_id: string,
     *     role: value-of<\Enlivy\Enums\Accounting\PostingRoles>|\Enlivy\Enums\Accounting\PostingRoles,
     *     organization_accounting_account_id: string,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params In some cases:
     * - `role` is bank or cash for a `bank_account`, revenue or expense for a `bank_transaction_cost_type`, and those
     *   or receivables or payables for a user
     */
    public function create(array $params, ?RequestOptions $opts = null): AccountingPostingRule
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var AccountingPostingRule */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /** @param array{organization_id?: string|null} $params */
    public function delete(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('DELETE', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts, EnlivyObject::class);
    }
}
