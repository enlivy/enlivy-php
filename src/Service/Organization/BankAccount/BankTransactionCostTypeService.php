<?php

declare(strict_types=1);

namespace Enlivy\Service\Organization\BankAccount;

use Enlivy\Collection;
use Enlivy\EnlivyObject;
use Enlivy\Organization\BankTransactionCostType;
use Enlivy\Service\AbstractService;
use Enlivy\Service\Concern\HasRestore;
use Enlivy\Service\Concern\HasTagging;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Service\Concern\HasIncludes;
use Enlivy\Util\RequestOptions;

class BankTransactionCostTypeService extends AbstractService
{
    use HasRestore;
    use HasTagging;
    use HasIncludes;
    use HasFilters;

    protected const string RESOURCE = 'bank-transaction-cost-types';
    protected const ?string RESOURCE_CLASS = BankTransactionCostType::class;

    public const array AVAILABLE_INCLUDES = [
        'organization',
        'deleted_by_user',
        'tag_ids',
    ];

    public const array AVAILABLE_FILTERS = [
        'title',
    ];

    /**
     * @param array{
     *     deleted?: -1|0|1,
     *     ids?: string|array<string>,
     *     title?: string,
     *     q_in?: string|array<string>,
     *     q?: string,
     *     limit?: int,
     *     page?: int,
     *     order_by?: string,
     *     order?: 'asc'|'desc',
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     * @return Collection<BankTransactionCostType>
     */
    public function list(array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params);
        $this->validateFilters($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<BankTransactionCostType> */
        return $this->requestCollection('GET', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function retrieve(string $id, array $params = [], ?RequestOptions $opts = null): BankTransactionCostType
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var BankTransactionCostType */
        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts);
    }

    /**
     * @param array{
     *     connection_required: bool,
     *     organization_bank_transaction_cost_type_id?: string|null,
     *     title_lang_map?: array<string, mixed>,
     *     description_lang_map?: array<string, mixed>,
     *     connection_types?: array<'invoice'|'receipt'|'bank_transaction'|'user'|'payslip'|'tax_filing_period'
     *         |'cash_register_z_report'|\Enlivy\Enums\BankTransaction\ConnectionTypes>,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params In some cases:
     * - `connection_types` is required when `connection_required` is `true`
     */
    public function create(array $params, ?RequestOptions $opts = null): BankTransactionCostType
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var BankTransactionCostType */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /**
     * @param array{
     *     organization_bank_transaction_cost_type_id?: string|null,
     *     title_lang_map?: array<string, mixed>,
     *     description_lang_map?: array<string, mixed>,
     *     connection_required?: bool,
     *     connection_types?: array<'invoice'|'receipt'|'bank_transaction'|'user'|'payslip'|'tax_filing_period'
     *         |'cash_register_z_report'|\Enlivy\Enums\BankTransaction\ConnectionTypes>,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params In some cases:
     * - `connection_types` is required for `connection_required` when the cost type holds none
     */
    public function update(string $id, array $params, ?RequestOptions $opts = null): BankTransactionCostType
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var BankTransactionCostType */
        return $this->request('PUT', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts);
    }

    /** @param array{organization_id?: string|null} $params */
    public function delete(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        return $this->request('DELETE', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts, EnlivyObject::class);
    }
}
