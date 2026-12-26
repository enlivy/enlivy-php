<?php

declare(strict_types=1);

namespace Enlivy\Service\Organization\Engagement;

use Enlivy\Collection;
use Enlivy\EnlivyObject;
use Enlivy\Organization\EngagementOptOut;
use Enlivy\Service\AbstractService;
use Enlivy\Service\Concern\HasEventTrails;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Service\Concern\HasIncludes;
use Enlivy\Util\RequestOptions;

class EngagementOptOutService extends AbstractService
{
    use HasEventTrails;
    use HasIncludes;
    use HasFilters;

    protected const string RESOURCE = 'engagement/opt-outs';
    protected const ?string RESOURCE_CLASS = EngagementOptOut::class;

    public const array AVAILABLE_INCLUDES = [
        'organization_user',
        'organization_prospect',
    ];

    public const array AVAILABLE_FILTERS = [
        'email',
        'organization_user_id',
        'organization_prospect_id',
    ];

    /**
     * @return Collection<EngagementOptOut>
     */
    public function list(array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params);
        $this->validateFilters($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<EngagementOptOut> */
        return $this->requestCollection('GET', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /**
     * Off one list, or off every engagement email when no list is sent.
     */
    public function create(array $params, ?RequestOptions $opts = null): EngagementOptOut
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var EngagementOptOut */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /**
     * Brings back only what a member of the organization took off, never what the person left.
     */
    public function delete(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('DELETE', $this->orgPath($orgId, self::RESOURCE . "/{$id}"), $params, $opts, EnlivyObject::class);
    }
}
