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
use Enlivy\Service\Concern\HasRestore;
use Enlivy\Util\RequestOptions;

/**
 * Emails sent one after the other to the people of a list.
 *
 * @method EngagementSequence restore(string $id, array $params = [], ?RequestOptions $opts = null)
 */
class EngagementSequenceService extends AbstractService
{
    use HasEventTrails;
    use HasRestore;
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

    /**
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

    public function retrieve(string $id, array $params = [], ?RequestOptions $opts = null): EngagementSequence
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var EngagementSequence */
        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$id}"), $params, $opts);
    }

    /**
     * It starts paused.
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
     */
    public function update(string $id, array $params, ?RequestOptions $opts = null): EngagementSequence
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var EngagementSequence */
        return $this->request('PUT', $this->orgPath($orgId, self::RESOURCE . "/{$id}"), $params, $opts);
    }

    public function delete(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('DELETE', $this->orgPath($orgId, self::RESOURCE . "/{$id}"), $params, $opts, EnlivyObject::class);
    }

    /**
     * Filters: `status`, `organization_user_id`, `organization_prospect_id`.
     *
     * @return Collection<EngagementSequenceEnrollment>
     */
    public function enrollments(string $id, array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params, self::ENROLLMENT_INCLUDES);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<EngagementSequenceEnrollment> */
        return $this->requestCollection('GET', $this->orgPath($orgId, self::RESOURCE . "/{$id}/enrollments"), $params, $opts, EngagementSequenceEnrollment::class);
    }
}
