<?php

declare(strict_types=1);

namespace Enlivy\Service\Organization\Engagement;

use Enlivy\Collection;
use Enlivy\EnlivyObject;
use Enlivy\Exception\InvalidArgumentException;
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
     * @param array{
     *     ids?: string|array<string>,
     *     email?: string,
     *     organization_user_id?: string,
     *     organization_prospect_id?: string,
     *     limit?: int,
     *     page?: int,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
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
     *
     * @param array{
     *     email?: string|null,
     *     organization_user_id?: string|null,
     *     organization_prospect_id?: string|null,
     *     organization_engagement_list_id?: string|null,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params In some cases:
     * - `email` is required without `organization_user_id` and `organization_prospect_id`
     * - `organization_user_id` is refused with `organization_prospect_id`
     */
    public function create(array $params, ?RequestOptions $opts = null): EngagementOptOut
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var EngagementOptOut */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /**
     * Brings an address back to one list, or to everything it left when no list is named. It brings back only what a
     * member of the organization took off, never what the person left.
     *
     * @param array{organization_engagement_list_id?: string, organization_id?: string|null} $params
     * @throws InvalidArgumentException When a key is none of these
     */
    public function delete(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        foreach (array_keys($params) as $key) {
            if (!in_array($key, ['organization_engagement_list_id', 'organization_id'], true)) {
                throw new InvalidArgumentException(
                    "engagementOptOuts->delete() takes no \"{$key}\". It takes 'organization_engagement_list_id' and 'organization_id'.",
                );
            }
        }

        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('DELETE', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts, EnlivyObject::class);
    }
}
