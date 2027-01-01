<?php

declare(strict_types=1);

namespace Enlivy\Service\Organization\Payslip;

use Enlivy\Collection;
use Enlivy\EnlivyObject;
use Enlivy\Organization\Payslip;
use Enlivy\Service\AbstractService;
use Enlivy\Service\Concern\HasDownload;
use Enlivy\Service\Concern\HasRestore;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Service\Concern\HasIncludes;
use Enlivy\Util\RequestOptions;

/**
 * @phpstan-type LineFields array{
 *     code: string,
 *     label_lang_map?: array<string, string>,
 *     quantity?: int|float|string|null,
 *     unit_code?: string|null,
 *     rate?: int|float|string|null,
 *     amount: int|float|string,
 *     source?: 'entered'|'computed'|'imported'|\Enlivy\Enums\Payslip\LineSources|null,
 *     source_reference_id?: string|null,
 *     order?: int|null,
 * }
 */
class PayslipService extends AbstractService
{
    use HasRestore;
    /** @use HasDownload<array{locale?: string, organization_id?: string|null}> */
    use HasDownload;
    use HasIncludes;
    use HasFilters;

    protected const string RESOURCE = 'payslips';
    protected const ?string RESOURCE_CLASS = Payslip::class;

    public const array AVAILABLE_INCLUDES = [
        'deleted_by_user',
        'organization',
        'organization_employment',
        'lines',
        'receiver_user',
        'sender_user',
        'books',
    ];

    public const array LIST_INCLUDES = [
        'deleted_by_user',
        'organization',
        'organization_employment',
        'lines',
        'receiver_user',
        'sender_user',
    ];

    public const array AVAILABLE_FILTERS = [
        'status',
        'organization_receiver_user_id',
        'organization_sender_user_id',
        'organization_user_id',
        'paid_at_from',
        'paid_at_to',
        'issued_at_from',
        'issued_at_to',
        'created_at_from',
        'created_at_to',
        'updated_at_from',
        'updated_at_to',
    ];

    /**
     * @param array{
     *     deleted?: -1|0|1,
     *     ids?: string|array<string>,
     *     organization_sender_user_id?: string,
     *     organization_receiver_user_id?: string,
     *     organization_user_id?: string,
     *     status?: 'pending'|'approval_required'|'rejected'|'approved'|'paid'|\Enlivy\Enums\Payslip\Statuses,
     *     paid_at_from?: string,
     *     paid_at_to?: string,
     *     issued_at_from?: string,
     *     issued_at_to?: string,
     *     created_at_from?: string,
     *     created_at_to?: string,
     *     updated_at_from?: string,
     *     updated_at_to?: string,
     *     q?: string,
     *     limit?: int,
     *     page?: int,
     *     order_by?: string,
     *     order?: 'asc'|'desc',
     *     include?: string|array<value-of<self::LIST_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params In some cases:
     * - send both ends of a range, or neither: one alone is refused. They are `paid_at_from` and `paid_at_to`,
     *   `issued_at_from` and `issued_at_to`, `created_at_from` and `created_at_to`, `updated_at_from` and
     *   `updated_at_to`
     * @return Collection<Payslip>
     */
    public function list(array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params, self::LIST_INCLUDES);
        $this->validateFilters($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<Payslip> */
        return $this->requestCollection('GET', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function retrieve(string $id, array $params = [], ?RequestOptions $opts = null): Payslip
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var Payslip */
        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts);
    }

    /**
     * @param array{
     *     organization_sender_user_id: string,
     *     organization_receiver_user_id: string,
     *     status: 'pending'|'approval_required'|'rejected'|'approved'|'paid'|\Enlivy\Enums\Payslip\Statuses,
     *     payment_method: 'bank_transfer'|'card_payment'|'stripe_card_payment'|'paypal'|'cash'|'paid_by_personal_funds'
     *         |\Enlivy\Enums\PaymentMethod,
     *     lines: array<LineFields>,
     *     currency: string,
     *     organization_employment_id?: string|null,
     *     period_start?: string|null,
     *     period_end?: string|null,
     *     organization_contract_id?: string|null,
     *     issued_at?: string|null,
     *     paid_at?: string|null,
     *     net_total?: int|float|string,
     *     tax_total?: int|float|string,
     *     total?: int|float|string,
     *     gross_total?: int|float|string,
     *     employee_contributions_total?: int|float|string,
     *     tax_relief_total?: int|float|string,
     *     taxable_amount?: int|float|string,
     *     post_tax_deductions_total?: int|float|string,
     *     paid_total?: int|float|string,
     *     employer_contributions_total?: int|float|string,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params In some cases:
     * - `lines.*.code` is a line code of the payroll country
     */
    public function create(array $params, ?RequestOptions $opts = null): Payslip
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var Payslip */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /**
     * @param array{
     *     organization_employment_id?: string|null,
     *     period_start?: string|null,
     *     period_end?: string|null,
     *     organization_sender_user_id?: string,
     *     organization_receiver_user_id?: string,
     *     organization_contract_id?: string|null,
     *     status?: 'pending'|'approval_required'|'rejected'|'approved'|'paid'|\Enlivy\Enums\Payslip\Statuses,
     *     payment_method?: 'bank_transfer'|'card_payment'|'stripe_card_payment'|'paypal'|'cash'|'paid_by_personal_funds'
     *         |\Enlivy\Enums\PaymentMethod,
     *     currency?: string,
     *     issued_at?: string|null,
     *     paid_at?: string|null,
     *     lines?: array<LineFields>|null,
     *     net_total?: int|float|string|null,
     *     tax_total?: int|float|string|null,
     *     total?: int|float|string|null,
     *     gross_total?: int|float|string|null,
     *     employee_contributions_total?: int|float|string|null,
     *     tax_relief_total?: int|float|string|null,
     *     taxable_amount?: int|float|string|null,
     *     post_tax_deductions_total?: int|float|string|null,
     *     paid_total?: int|float|string|null,
     *     employer_contributions_total?: int|float|string|null,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params Rows already stored:
     * - `lines`: what you send takes the place of every stored row, so send them all
     * In some cases:
     * - `lines.*.code` is a line code of the payroll country
     */
    public function update(string $id, array $params, ?RequestOptions $opts = null): Payslip
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var Payslip */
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
