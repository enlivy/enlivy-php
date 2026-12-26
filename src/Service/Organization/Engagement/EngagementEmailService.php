<?php

declare(strict_types=1);

namespace Enlivy\Service\Organization\Engagement;

use Enlivy\Collection;
use Enlivy\EnlivyObject;
use Enlivy\Organization\EngagementEmail;
use Enlivy\Organization\EngagementEmailRecipient;
use Enlivy\Service\AbstractService;
use Enlivy\Service\Concern\HasEventTrails;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Service\Concern\HasIncludes;
use Enlivy\Service\Concern\HasRestore;
use Enlivy\Util\RequestOptions;

/**
 * Marketing emails: a one-off for lists, or one a sequence sends.
 *
 * @method EngagementEmail restore(string $id, array $params = [], ?RequestOptions $opts = null)
 */
class EngagementEmailService extends AbstractService
{
    use HasEventTrails;
    use HasRestore;
    use HasIncludes;
    use HasFilters;

    protected const string RESOURCE = 'engagement/emails';
    protected const ?string RESOURCE_CLASS = EngagementEmail::class;

    public const array AVAILABLE_INCLUDES = [
        'lists',
        'organization_project',
        'reply_inbox',
        'stats',
        'created_by_user',
        'sent_by_user',
        'deleted_by_user',
    ];

    public const array LIST_INCLUDES = [
        'lists',
        'organization_project',
        'reply_inbox',
        'created_by_user',
        'sent_by_user',
        'deleted_by_user',
    ];

    public const array RECIPIENT_INCLUDES = [
        'sent_to_organization_user',
        'sent_to_organization_prospect',
    ];

    public const array AVAILABLE_FILTERS = [
        'kind',
        'status',
    ];

    /**
     * @return Collection<EngagementEmail>
     */
    public function list(array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params, self::LIST_INCLUDES);
        $this->validateFilters($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<EngagementEmail> */
        return $this->requestCollection('GET', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    public function retrieve(string $id, array $params = [], ?RequestOptions $opts = null): EngagementEmail
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var EngagementEmail */
        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$id}"), $params, $opts);
    }

    public function create(array $params, ?RequestOptions $opts = null): EngagementEmail
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var EngagementEmail */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /**
     * A one-off changes only while it is a draft.
     */
    public function update(string $id, array $params, ?RequestOptions $opts = null): EngagementEmail
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var EngagementEmail */
        return $this->request('PUT', $this->orgPath($orgId, self::RESOURCE . "/{$id}"), $params, $opts);
    }

    public function delete(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('DELETE', $this->orgPath($orgId, self::RESOURCE . "/{$id}"), $params, $opts, EnlivyObject::class);
    }

    /**
     * Render a `document` as it would arrive, or answer its issues. Saves nothing.
     */
    public function preview(array $params, ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . '/preview'), $params, $opts, EnlivyObject::class);
    }

    /**
     * Now, or at its `scheduled_at`.
     */
    public function send(string $id, array $params = [], ?RequestOptions $opts = null): EngagementEmail
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var EngagementEmail */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . "/{$id}/send"), $params, $opts);
    }

    /**
     * A scheduled email is a draft again; one being sent reaches nobody else.
     */
    public function cancel(string $id, array $params = [], ?RequestOptions $opts = null): EngagementEmail
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var EngagementEmail */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . "/{$id}/cancel"), $params, $opts);
    }

    /**
     * To your own address.
     */
    public function testSend(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . "/{$id}/test-send"), $params, $opts, EnlivyObject::class);
    }

    /**
     * Filters: `opened`, `clicked`, `delivery_status`.
     *
     * @return Collection<EngagementEmailRecipient>
     */
    public function recipients(string $id, array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params, self::RECIPIENT_INCLUDES);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<EngagementEmailRecipient> */
        return $this->requestCollection('GET', $this->orgPath($orgId, self::RESOURCE . "/{$id}/recipients"), $params, $opts, EngagementEmailRecipient::class);
    }
}
