<?php

declare(strict_types=1);

namespace Enlivy\Service\ClientPortal;

use Enlivy\Collection;
use Enlivy\EnlivyObject;
use Enlivy\Organization\UserIdentityDocument;
use Enlivy\Util\RequestOptions;

class ProfileService extends AbstractPortalService
{
    public function retrieve(array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->portalPath($orgId, 'profile'), $params, $opts);
    }

    public function update(array $params, ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('PUT', $this->portalPath($orgId, 'profile'), $params, $opts);
    }

    public function billingReadiness(array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->portalPath($orgId, 'profile/billing-readiness'), $params, $opts);
    }

    /**
     * @return Collection<UserIdentityDocument>
     */
    public function identityDocuments(array $params = [], ?RequestOptions $opts = null): Collection
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<UserIdentityDocument> */
        return $this->requestCollection('GET', $this->portalPath($orgId, 'profile/identity-documents'), $params, $opts, UserIdentityDocument::class);
    }

    /**
     * A correction is a new document; the portal neither edits nor removes one.
     */
    public function createIdentityDocument(array $params, ?RequestOptions $opts = null): UserIdentityDocument
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var UserIdentityDocument */
        return $this->request('POST', $this->portalPath($orgId, 'profile/identity-documents'), $params, $opts, UserIdentityDocument::class);
    }

    /**
     * What the portal should show this customer: which sections have anything in them.
     */
    public function overview(array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->portalPath($orgId, 'overview'), $params, $opts);
    }
}
