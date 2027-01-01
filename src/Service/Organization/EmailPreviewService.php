<?php

declare(strict_types=1);

namespace Enlivy\Service\Organization;

use Enlivy\Collection;
use Enlivy\EnlivyObject;
use Enlivy\Service\AbstractService;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Util\RequestOptions;

class EmailPreviewService extends AbstractService
{
    use HasFilters;

    protected const string RESOURCE = 'email-preview';

    public const array AVAILABLE_FILTERS = [];

    /**
     * @param array{organization_id?: string|null} $params
     * @return Collection<EnlivyObject>
     */
    public function list(array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateFilters($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->requestCollection('GET', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /**
     * The email as it would be sent: a page, read as `html`.
     *
     * @param array{organization_id?: string|null} $params
     */
    public function retrieve(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);
        $response = $this->client->getRequestor()->requestPage('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts);

        $preview = EnlivyObject::constructFrom(['html' => $response->body]);
        $preview->setLastResponse($response);

        return $preview;
    }
}
