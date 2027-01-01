<?php

declare(strict_types=1);

namespace Enlivy\Service\ClientPortal;

use Enlivy\Collection;
use Enlivy\EnlivyObject;
use Enlivy\Organization\ReceivedEngagementEmail;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Util\RequestOptions;

/**
 * The marketing emails a customer receives, and which of them they still want.
 */
class EngagementService extends AbstractPortalService
{
    use HasFilters;

    /**
     * Newest first.
     *
     * @param array{
     *     limit?: int,
     *     page?: int,
     *     organization_id?: string|null,
     * } $params
     * @return Collection<ReceivedEngagementEmail>
     */
    public function receivedEmails(array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateFilters($params, []);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<ReceivedEngagementEmail> */
        return $this->requestCollection('GET', $this->portalPath($orgId, 'engagement/received-emails'), $params, $opts, ReceivedEngagementEmail::class);
    }

    /**
     * The lists that reach the customer's address today, and whether they left each of them or all of them.
     *
     * @param array{organization_id?: string|null} $params
     */
    public function preferences(array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->portalPath($orgId, 'engagement/preferences'), $params, $opts, EnlivyObject::class);
    }

    /**
     * `opted_out` for one `organization_engagement_list_id`, or for every engagement email when no list is sent.
     *
     * @param array{
     *     organization_engagement_list_id: string|null,
     *     opted_out: bool,
     *     organization_id?: string|null,
     * } $params
     */
    public function updatePreferences(array $params, ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('PUT', $this->portalPath($orgId, 'engagement/preferences'), $params, $opts, EnlivyObject::class);
    }
}
