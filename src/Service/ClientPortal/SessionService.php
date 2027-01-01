<?php

declare(strict_types=1);

namespace Enlivy\Service\ClientPortal;

use Enlivy\Collection;
use Enlivy\EnlivyObject;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Util\RequestOptions;

/**
 * Magic-authentication session selection.
 *
 * When a portal session resolves to more than one organization user (e.g. the
 * same email belongs to several users), the session enters an awaiting-selection
 * state: list the candidates, then bind the session to one of them.
 */
class SessionService extends AbstractPortalService
{
    use HasFilters;

    /** @return Collection<EnlivyObject> */
    public function candidateUsers(array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateFilters($params, []);

        return $this->requestCollection('GET', $this->portalRootPath('session/candidate-users'), $params, $opts);
    }

    /** @param array{organization_user_id: string} $params */
    public function bindUser(array $params, ?RequestOptions $opts = null): EnlivyObject
    {
        return $this->request('POST', $this->portalRootPath('session/bind-user'), $params, $opts);
    }
}
