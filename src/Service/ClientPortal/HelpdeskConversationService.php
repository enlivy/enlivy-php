<?php

declare(strict_types=1);

namespace Enlivy\Service\ClientPortal;

use Enlivy\Collection;
use Enlivy\Organization\HelpdeskConversation;
use Enlivy\Organization\HelpdeskConversationMessage;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Service\Concern\HasIncludes;
use Enlivy\Util\RequestOptions;

/**
 * The customer's own side of the desk.
 *
 * This lane shows a customer only their own threads, and only the part of each thread meant for
 * them: internal notes and activity rows never appear, and a thread marked spam is never reported
 * as such. There is no paging and no ordering to choose — newest activity leads.
 *
 * The inbox is not the caller's to pick; the organization's default customer-facing one is used.
 */
class HelpdeskConversationService extends AbstractPortalService
{
    use HasFilters;
    use HasIncludes;

    protected const ?string RESOURCE_CLASS = HelpdeskConversation::class;

    public const array AVAILABLE_INCLUDES = [
        'messages',
        'lifecycle',
    ];

    public const array AVAILABLE_FILTERS = [];

    /**
     * @param array{
     *     limit?: int,
     *     page?: int,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     * @return Collection<HelpdeskConversation>
     */
    public function list(array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params);
        $this->validateFilters($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<HelpdeskConversation> */
        return $this->requestCollection('GET', $this->portalPath($orgId, 'helpdesk/conversations'), $params, $opts);
    }

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function retrieve(string $id, array $params = [], ?RequestOptions $opts = null): HelpdeskConversation
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var HelpdeskConversation */
        return $this->request('GET', $this->portalPath($orgId, "helpdesk/conversations/{$this->segment($id)}"), $params, $opts);
    }

    /**
     * Takes `subject`, `locale`, `content`, `content_type` and `attachment_ids`. Who is asking
     * comes from the portal session, so no contact details are accepted here.
     *
     * @param array{
     *     subject?: string|null,
     *     locale?: string|null,
     *     content?: string|null,
     *     content_type?: value-of<\Enlivy\Enums\Helpdesk\MessageContentTypes>|\Enlivy\Enums\Helpdesk\MessageContentTypes
     *         |null,
     *     attachment_ids?: array<string>|null,
     *     organization_id?: string|null,
     * } $params
     */
    public function create(array $params = [], ?RequestOptions $opts = null): HelpdeskConversation
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var HelpdeskConversation */
        return $this->request('POST', $this->portalPath($orgId, 'helpdesk/conversations'), $params, $opts);
    }

    /**
     * @param array{organization_id?: string|null} $params
     * @return Collection<HelpdeskConversationMessage>
     */
    public function messages(string $id, array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateFilters($params, []);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<HelpdeskConversationMessage> */
        return $this->requestCollection(
            'GET',
            $this->portalPath($orgId, "helpdesk/conversations/{$this->segment($id)}/messages"),
            $params,
            $opts,
            HelpdeskConversationMessage::class,
        );
    }

    /**
     * @param array{
     *     content?: string|null,
     *     content_type?: value-of<\Enlivy\Enums\Helpdesk\MessageContentTypes>|\Enlivy\Enums\Helpdesk\MessageContentTypes
     *         |null,
     *     attachment_ids?: array<string>|null,
     *     organization_id?: string|null,
     * } $params
     */
    public function postMessage(string $id, array $params, ?RequestOptions $opts = null): HelpdeskConversationMessage
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var HelpdeskConversationMessage */
        return $this->request(
            'POST',
            $this->portalPath($orgId, "helpdesk/conversations/{$this->segment($id)}/messages"),
            $params,
            $opts,
            HelpdeskConversationMessage::class,
        );
    }

    /** @param array{organization_helpdesk_conversation_message_id: string, organization_id?: string|null} $params */
    public function markRead(string $id, array $params, ?RequestOptions $opts = null): HelpdeskConversation
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var HelpdeskConversation */
        return $this->request('POST', $this->portalPath($orgId, "helpdesk/conversations/{$this->segment($id)}/read"), $params, $opts);
    }

    /**
     * `rating` is 1 to 5, with an optional `rating_comment`.
     *
     * @param array{
     *     rating: int,
     *     rating_comment?: string|null,
     *     organization_id?: string|null,
     * } $params
     */
    public function rate(string $id, array $params, ?RequestOptions $opts = null): HelpdeskConversation
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var HelpdeskConversation */
        return $this->request('POST', $this->portalPath($orgId, "helpdesk/conversations/{$this->segment($id)}/rating"), $params, $opts);
    }

    /**
     * Answers 204, so there is nothing to read back.
     *
     * @param array{is_typing: bool, organization_id?: string|null} $params
     */
    public function typing(string $id, array $params, ?RequestOptions $opts = null): void
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        $this->client->getRequestor()->requestPage('POST', $this->portalPath($orgId, "helpdesk/conversations/{$this->segment($id)}/typing"), $params, $opts);
    }
}
