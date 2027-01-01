<?php

declare(strict_types=1);

namespace Enlivy\Service\Organization\Engagement;

use Enlivy\Collection;
use Enlivy\EnlivyObject;
use Enlivy\Organization\EngagementSequence;
use Enlivy\Organization\EngagementSequenceEnrollment;
use Enlivy\Service\AbstractService;
use Enlivy\Service\Concern\HasEventTrails;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Service\Concern\HasIncludes;
use Enlivy\Service\Concern\HasRecordRestore;
use Enlivy\Util\RequestOptions;

/**
 * Emails sent one after the other to the people of a list.
 *
 * @method EngagementSequence restore(string $id, array $params = [], ?RequestOptions $opts = null)
 */
class EngagementSequenceService extends AbstractService
{
    use HasEventTrails;
    use HasRecordRestore;
    use HasIncludes;
    use HasFilters;

    protected const string RESOURCE = 'engagement/sequences';
    protected const ?string RESOURCE_CLASS = EngagementSequence::class;

    public const array AVAILABLE_INCLUDES = [
        'list',
        'steps',
        'stats',
        'reply_readiness',
        'created_by_user',
        'deleted_by_user',
        'steps.engagement_email',
    ];

    public const array LIST_INCLUDES = [
        'list',
        'steps',
        'created_by_user',
        'deleted_by_user',
        'steps.engagement_email',
    ];

    public const array ENROLLMENT_INCLUDES = [
        'organization_user',
        'organization_prospect',
    ];

    public const array AVAILABLE_FILTERS = [
        'status',
        'organization_engagement_list_id',
    ];

    public const array ENROLLMENT_FILTERS = [
        'status',
        'organization_user_id',
        'organization_prospect_id',
    ];

    /**
     * @param array{
     *     ids?: string|array<string>,
     *     deleted?: -1|0|1,
     *     status?: 'paused'|'live'|\Enlivy\Enums\Engagement\SequenceStatuses,
     *     organization_engagement_list_id?: string,
     *     include_meta?: 'navigation'|array<'navigation'>,
     *     q_in?: array<string>,
     *     q?: string,
     *     limit?: int,
     *     page?: int,
     *     order_by?: string,
     *     order?: 'asc'|'desc',
     *     include?: string|array<value-of<self::LIST_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     * @return Collection<EngagementSequence>
     */
    public function list(array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params, self::LIST_INCLUDES);
        $this->validateFilters($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<EngagementSequence> */
        return $this->requestCollection('GET', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function retrieve(string $id, array $params = [], ?RequestOptions $opts = null): EngagementSequence
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var EngagementSequence */
        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts);
    }

    /**
     * It starts paused.
     *
     * @param array{
     *     name: string,
     *     organization_engagement_list_id: string,
     *     stops_on_reply?: bool,
     *     steps?: array<array{organization_engagement_email_id: string, wait_minutes: int}>|null,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     */
    public function create(array $params, ?RequestOptions $opts = null): EngagementSequence
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var EngagementSequence */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /**
     * `status` takes it live or pauses it. The `steps` sent replace all of its own.
     *
     * @param array{
     *     name?: string,
     *     status?: 'paused'|'live'|\Enlivy\Enums\Engagement\SequenceStatuses,
     *     enroll_existing?: bool,
     *     stops_on_reply?: bool,
     *     steps?: array<array{organization_engagement_email_id: string, wait_minutes: int}>|null,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params Rows already stored:
     * - `steps`: what you send takes the place of every stored row, so send them all
     * In some cases:
     * - `enroll_existing` is refused unless `status` is `live`
     */
    public function update(string $id, array $params, ?RequestOptions $opts = null): EngagementSequence
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var EngagementSequence */
        return $this->request('PUT', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts);
    }

    /** @param array{organization_id?: string|null} $params */
    public function delete(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('DELETE', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts, EnlivyObject::class);
    }

    /**
     * Filters: `status`, `organization_user_id`, `organization_prospect_id`.
     *
     * @param array{
     *     ids?: string|array<string>,
     *     status?: 'active'|'completed'|'exited'|'skipped'|\Enlivy\Enums\Engagement\EnrollmentStatuses,
     *     organization_user_id?: string,
     *     organization_prospect_id?: string,
     *     limit?: int,
     *     page?: int,
     *     include?: string|array<value-of<self::ENROLLMENT_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     * @return Collection<EngagementSequenceEnrollment>
     */
    public function enrollments(string $id, array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params, self::ENROLLMENT_INCLUDES);
        $this->validateFilters($params, self::ENROLLMENT_FILTERS);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<EngagementSequenceEnrollment> */
        return $this->requestCollection('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/enrollments"), $params, $opts, EngagementSequenceEnrollment::class);
    }
}
