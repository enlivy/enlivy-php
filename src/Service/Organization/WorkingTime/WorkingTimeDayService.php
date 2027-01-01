<?php

declare(strict_types=1);

namespace Enlivy\Service\Organization\WorkingTime;

use Enlivy\Collection;
use Enlivy\EnlivyObject;
use Enlivy\Organization\WorkingTimeDay;
use Enlivy\Service\AbstractService;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Service\Concern\HasIncludes;
use Enlivy\Util\RequestOptions;

class WorkingTimeDayService extends AbstractService
{
    use HasIncludes;
    use HasFilters;

    protected const string RESOURCE = 'working-time-days';
    protected const ?string RESOURCE_CLASS = WorkingTimeDay::class;

    public const array AVAILABLE_INCLUDES = [
        'organization',
        'organization_employment',
        'organization_working_time_day_breaks',
    ];

    public const array AVAILABLE_FILTERS = [
        'organization_employment_id',
        'date_from',
        'date_to',
    ];

    /**
     * @param array{
     *     ids?: string|array<string>,
     *     organization_employment_id?: string,
     *     date_from?: string,
     *     date_to?: string,
     *     limit?: int,
     *     page?: int,
     *     order_by?: string,
     *     order?: 'asc'|'desc',
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     * @return Collection<WorkingTimeDay>
     */
    public function list(array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params);
        $this->validateFilters($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<WorkingTimeDay> */
        return $this->requestCollection('GET', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /**
     * @param array{
     *     organization_employment_id: string,
     *     month: string,
     *     organization_id?: string|null,
     * } $params
     */
    public function month(array $params, ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . '/month'), $params, $opts, EnlivyObject::class);
    }

    /**
     * @param array{
     *     organization_employment_id: string,
     *     month: string,
     *     days: array<array{
     *         date: string,
     *         disposition: 'worked'|'absent'|'rest_day'|'public_holiday'|'scheduled_non_working_day'|'unknown'
     *             |\Enlivy\Enums\WorkingTime\DayDispositions,
     *         reason?: string|null,
     *         expected_version?: int|null,
     *         breaks?: array<array{
     *             type: 'meal'|'rest'|'other'|\Enlivy\Enums\WorkingTime\BreakTypes,
     *             started_at: string,
     *             ended_at: string,
     *             is_paid?: bool|null,
     *         }>|null,
     *         started_at?: string|null,
     *         ended_at?: string|null,
     *         break_minutes?: int,
     *         worked_hours?: int|float|string,
     *         worked_days?: int|float|string,
     *         night_hours?: int|float|string,
     *         overtime_hours?: int|float|string,
     *         weekend_hours?: int|float|string,
     *         absence_reason?: 'annual_leave'|'paid_event_leave'|'unpaid_leave'|'sick_leave'|'work_accident'
     *             |'maternity_leave'|'paternity_leave'|'parental_leave'|'caregiver_leave'|'unexcused_absence'
     *             |\Enlivy\Enums\WorkingTime\AbsenceReasons|null,
     *         work_site?: string|null,
     *     }>,
     *     organization_id?: string|null,
     * } $params Rows already stored:
     * - `days`: a day already recorded is changed, and one you leave out stays
     * - `days.*.breaks`: what you send takes the place of every stored row, so send them all
     * In some cases:
     * - `days.*.started_at` and `days.*.ended_at` are required beside hours where the country of the employment
     *   records start and end
     * - `days.*.worked_hours` is required for worked without `started_at` and `ended_at`, and refused with
     *   `started_at` and `ended_at`, and refused for any other disposition
     * - `days.*.absence_reason` is required when `disposition` is `absent`
     * - `days.*.break_minutes` is refused with `breaks`
     * - `days.*.night_hours`, `days.*.overtime_hours` and `days.*.weekend_hours` are each above 0 for worked alone
     */
    public function upsertMonth(array $params, ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('PUT', $this->orgPath($orgId, self::RESOURCE . '/month'), $params, $opts, EnlivyObject::class);
    }

    /**
     * @param array{
     *     organization_employment_id: string,
     *     month: string,
     *     attestation_method: 'supervisor_approved'|'period_close'|'signed_document'
     *         |\Enlivy\Enums\WorkingTime\AttestationMethods,
     *     organization_id?: string|null,
     * } $params
     */
    public function attestMonth(array $params, ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . '/month/attest'), $params, $opts, EnlivyObject::class);
    }
}
