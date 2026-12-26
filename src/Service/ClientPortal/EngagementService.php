<?php

declare(strict_types=1);

namespace Enlivy\Service\ClientPortal;

use Enlivy\Collection;
use Enlivy\EnlivyObject;
use Enlivy\Organization\ReceivedEngagementEmail;
use Enlivy\Util\RequestOptions;

/**
 * The marketing emails a customer receives, and which of them they still want.
 */
class EngagementService extends AbstractPortalService
{
    /**
     * Newest first.
     *
     * @return Collection<ReceivedEngagementEmail>
     */
    public function receivedEmails(array $params = [], ?RequestOptions $opts = null): Collection
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<ReceivedEngagementEmail> */
        return $this->requestCollection('GET', $this->portalPath($orgId, 'engagement/received-emails'), $params, $opts, ReceivedEngagementEmail::class);
    }

    /**
     * The lists that reach the customer's address today, and whether they left each of them or all of them.
     */
    public function preferences(array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->portalPath($orgId, 'engagement/preferences'), $params, $opts, EnlivyObject::class);
    }

    /**
     * `opted_out` for one `organization_engagement_list_id`, or for every engagement email when no list is sent.
     */
    public function updatePreferences(array $params, ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('PUT', $this->portalPath($orgId, 'engagement/preferences'), $params, $opts, EnlivyObject::class);
    }
}
