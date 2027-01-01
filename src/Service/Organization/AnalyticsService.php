<?php

declare(strict_types=1);

namespace Enlivy\Service\Organization;

use Enlivy\Collection;
use Enlivy\EnlivyObject;
use Enlivy\Service\AbstractService;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Util\RequestOptions;

class AnalyticsService extends AbstractService
{
    use HasFilters;

    /** @param array{organization_id?: string|null} $params */
    public function cashflow(array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, 'analytics/cashflow'), $params, $opts);
    }

    /**
     * @param array{
     *     entities: string|array<string>,
     *     start_date: string,
     *     end_date: string,
     *     convert_to_currency?: string,
     *     organization_id?: string|null,
     * } $params
     */
    public function cashflowByType(string $type, array $params, ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, "analytics/cashflow/{$this->segment($type)}"), $params, $opts);
    }

    /** @param array{organization_id?: string|null} $params */
    public function bankTransactions(array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, 'bank-transactions/analytics'), $params, $opts);
    }

    /**
     * @param array{
     *     start_date: string,
     *     end_date: string,
     *     organization_sender_user_id?: string,
     *     organization_receiver_user_id?: string,
     *     convert_to_currency?: string,
     *     organization_bank_account_id?: string,
     *     direction?: 'inbound'|'outbound'|\Enlivy\Enums\Receipt\Directions,
     *     entity_state?: 'any'|'attached'|'unattached'|'type_assigned'|'type_assigned_no_connections',
     *     organization_id?: string|null,
     * } $params
     */
    public function bankTransactionsByType(string $type, array $params, ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, "bank-transactions/analytics/{$this->segment($type)}"), $params, $opts);
    }

    /** @param array{organization_id?: string|null} $params */
    public function billingSchedules(array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, 'billing-schedules/analytics'), $params, $opts);
    }

    /**
     * @param array{
     *     start_date: string,
     *     end_date: string,
     *     direction?: 'inbound'|'outbound'|\Enlivy\Enums\Receipt\Directions,
     *     organization_sender_user_id?: string,
     *     organization_receiver_user_id?: string,
     *     convert_to_currency?: string,
     *     group_by_user_role?: 'sender'|'receiver',
     *     payment_entity_state?: 'any'|'attached'|'unattached',
     *     organization_id?: string|null,
     * } $params
     */
    public function billingSchedulesByType(string $type, array $params, ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, "billing-schedules/analytics/{$this->segment($type)}"), $params, $opts);
    }

    /** @param array{organization_id?: string|null} $params */
    public function invoices(array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, 'invoices/analytics'), $params, $opts);
    }

    /**
     * @param array{
     *     start_date: string,
     *     end_date: string,
     *     organization_sender_user_id?: string,
     *     organization_receiver_user_id?: string,
     *     convert_to_currency?: string,
     *     direction?: 'inbound'|'outbound'|\Enlivy\Enums\Receipt\Directions,
     *     group_by_user_role?: 'sender'|'receiver',
     *     organization_id?: string|null,
     * } $params
     */
    public function invoicesByType(string $type, array $params, ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, "invoices/analytics/{$this->segment($type)}"), $params, $opts);
    }

    /**
     * What unpaid invoices still ask for, one row per currency: `receivable_*` for what customers owe the
     * organization and `payable_*` for what it owes, open and overdue. Amounts are decimal strings. Takes no filters.
     *
     * @param array{organization_id?: string|null} $params
     * @return Collection<EnlivyObject>
     */
    public function unpaidInvoiceTotals(array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateFilters($params, []);
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->requestCollection('GET', $this->orgPath($orgId, 'invoices/analytics/unpaid-totals'), $params, $opts);
    }

    /** @param array{organization_id?: string|null} $params */
    public function payslips(array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, 'payslips/analytics'), $params, $opts);
    }

    /**
     * @param array{
     *     start_date: string,
     *     end_date: string,
     *     organization_sender_user_id?: string,
     *     organization_receiver_user_id?: string,
     *     convert_to_currency?: string,
     *     group_by_user_role?: 'sender'|'receiver'|'organization_sender_user_id'|'organization_receiver_user_id',
     *     organization_id?: string|null,
     * } $params
     */
    public function payslipsByType(string $type, array $params, ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, "payslips/analytics/{$this->segment($type)}"), $params, $opts);
    }

    /** @param array{organization_id?: string|null} $params */
    public function prospects(array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, 'prospects/analytics'), $params, $opts);
    }

    /**
     * @param array{
     *     start_date: string,
     *     end_date: string,
     *     assigned_organization_user_id?: string,
     *     assigned_organization_project_id?: string,
     *     source_type?: 'inbound'|'outbound'|\Enlivy\Enums\Prospect\SourceTypes,
     *     convert_to_currency?: string,
     *     organization_id?: string|null,
     * } $params
     */
    public function prospectsByType(string $type, array $params, ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, "prospects/analytics/{$this->segment($type)}"), $params, $opts);
    }

    /** @param array{organization_id?: string|null} $params */
    public function receipts(array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, 'receipts/analytics'), $params, $opts);
    }

    /**
     * @param array{
     *     start_date: string,
     *     end_date: string,
     *     invoice_state?: 'any'|'attached'|'unattached',
     *     direction?: 'inbound'|'outbound'|\Enlivy\Enums\Receipt\Directions,
     *     group_by_user_role?: 'sender'|'receiver',
     *     convert_to_currency?: string,
     *     organization_sender_user_id?: string,
     *     organization_receiver_user_id?: string,
     *     organization_id?: string|null,
     * } $params
     */
    public function receiptsByType(string $type, array $params, ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, "receipts/analytics/{$this->segment($type)}"), $params, $opts);
    }
}
