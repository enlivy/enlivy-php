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
use Enlivy\Service\Concern\HasRecordRestore;
use Enlivy\Util\RequestOptions;

/**
 * Marketing emails: a one-off for lists, or one a sequence sends.
 *
 * @method EngagementEmail restore(string $id, array $params = [], ?RequestOptions $opts = null)
 */
class EngagementEmailService extends AbstractService
{
    use HasEventTrails;
    use HasRecordRestore;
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

    public const array RECIPIENT_FILTERS = [
        'opened',
        'clicked',
        'delivery_status',
    ];

    /**
     * @param array{
     *     ids?: string|array<string>,
     *     deleted?: -1|0|1,
     *     kind?: 'one_off'|'evergreen'|\Enlivy\Enums\Engagement\EmailKinds,
     *     status?: 'draft'|'scheduled'|'sending'|'sent'|'cancelled'|'live'|'paused'
     *         |\Enlivy\Enums\Engagement\EmailStatuses,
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

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function retrieve(string $id, array $params = [], ?RequestOptions $opts = null): EngagementEmail
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var EngagementEmail */
        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts);
    }

    /**
     * @param array{
     *     kind: 'one_off'|'evergreen'|\Enlivy\Enums\Engagement\EmailKinds,
     *     name: string,
     *     document: array<string, mixed>,
     *     status?: 'draft'|'live'|'paused'|\Enlivy\Enums\Engagement\EmailStatuses|null,
     *     ignores_opt_outs?: bool,
     *     organization_engagement_list_ids?: array<string>|null,
     *     scheduled_at?: string|null,
     *     organization_project_id?: string|null,
     *     utm_campaign?: string|null,
     *     reply_organization_helpdesk_inbox_id?: string|null,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params In some cases:
     * - `status` is refused unless `kind` is `evergreen`
     * - `ignores_opt_outs` is true for a `one_off` email alone
     * - `organization_engagement_list_ids` and `scheduled_at` are refused unless `kind` is `one_off`
     */
    public function create(array $params, ?RequestOptions $opts = null): EngagementEmail
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var EngagementEmail */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /**
     * A one-off changes only while it is a draft.
     *
     * @param array{
     *     status?: 'draft'|'live'|'paused'|\Enlivy\Enums\Engagement\EmailStatuses,
     *     ignores_opt_outs?: bool,
     *     organization_engagement_list_ids?: array<string>|null,
     *     scheduled_at?: string|null,
     *     name?: string,
     *     document?: array<string, mixed>,
     *     organization_project_id?: string|null,
     *     utm_campaign?: string|null,
     *     reply_organization_helpdesk_inbox_id?: string|null,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params In some cases:
     * - `status` is taken for an evergreen email
     * - `ignores_opt_outs` is true for a `one_off` email alone
     * - `organization_engagement_list_ids` and `scheduled_at` are taken for a `one_off` email
     */
    public function update(string $id, array $params, ?RequestOptions $opts = null): EngagementEmail
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var EngagementEmail */
        return $this->request('PUT', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts);
    }

    /** @param array{organization_id?: string|null} $params */
    public function delete(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('DELETE', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts, EnlivyObject::class);
    }

    /**
     * Render a `document` as it would arrive, or answer its issues. Saves nothing.
     *
     * @param array{document: array<string, mixed>, organization_id?: string|null} $params
     */
    public function preview(array $params, ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . '/preview'), $params, $opts, EnlivyObject::class);
    }

    /**
     * Now, or at its `scheduled_at`.
     *
     * @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params
     */
    public function send(string $id, array $params = [], ?RequestOptions $opts = null): EngagementEmail
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var EngagementEmail */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/send"), $params, $opts);
    }

    /**
     * A scheduled email is a draft again; one being sent reaches nobody else.
     *
     * @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params
     */
    public function cancel(string $id, array $params = [], ?RequestOptions $opts = null): EngagementEmail
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var EngagementEmail */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/cancel"), $params, $opts);
    }

    /**
     * To your own address.
     *
     * @param array{organization_id?: string|null} $params
     */
    public function testSend(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/test-send"), $params, $opts, EnlivyObject::class);
    }

    /**
     * Filters: `opened`, `clicked`, `delivery_status`.
     *
     * @param array{
     *     ids?: string|array<string>,
     *     opened?: bool,
     *     clicked?: bool,
     *     delivery_status?: 'pending'|'accepted'|'sent'|'delivered'|'undelivered'|'failed'|'unknown'|'bounced'
     *         |'complained'|'suppressed'|\Enlivy\Enums\MessageDelivery\MessageDeliveryStatuses,
     *     limit?: int,
     *     page?: int,
     *     include?: string|array<value-of<self::RECIPIENT_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     * @return Collection<EngagementEmailRecipient>
     */
    public function recipients(string $id, array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params, self::RECIPIENT_INCLUDES);
        $this->validateFilters($params, self::RECIPIENT_FILTERS);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<EngagementEmailRecipient> */
        return $this->requestCollection('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/recipients"), $params, $opts, EngagementEmailRecipient::class);
    }
}
