<?php

declare(strict_types=1);

namespace Enlivy\Service\Organization\Helpdesk;

use Enlivy\Collection;
use Enlivy\Organization\HelpdeskConversationMessage;
use Enlivy\Service\AbstractService;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Service\Concern\HasIncludes;
use Enlivy\Util\RequestOptions;

/**
 * Messages hang off a conversation, so every call names its thread first.
 *
 * A message cannot be edited or deleted; `redact()` is how a line is taken back.
 */
class HelpdeskConversationMessageService extends AbstractService
{
    use HasIncludes;
    use HasFilters;

    protected const ?string RESOURCE_CLASS = HelpdeskConversationMessage::class;

    public const array AVAILABLE_INCLUDES = [
        'organization',
        'conversation',
        'author_organization_user',
        'author_organization_prospect',
        'attachments',
        'deliveries',
    ];

    public const array AVAILABLE_FILTERS = [
        'type',
    ];

    /**
     * @param array{
     *     type?: 'incoming'|'outgoing'|'note'|'activity'|\Enlivy\Enums\Helpdesk\MessageTypes,
     *     limit?: int,
     *     page?: int,
     *     order_by?: string,
     *     order?: 'asc'|'desc',
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     * @return Collection<HelpdeskConversationMessage>
     */
    public function list(string $conversationId, array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params);
        $this->validateFilters($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<HelpdeskConversationMessage> */
        return $this->requestCollection('GET', $this->orgPath($orgId, "helpdesk/conversations/{$this->segment($conversationId)}/messages"), $params, $opts);
    }

    /**
     * `type` accepts `outgoing` or `note` only — an incoming message is the customer's to write.
     * Pass `deliver_email` false to record a reply without mailing it.
     *
     * @param array{
     *     type: 'outgoing'|'note'|\Enlivy\Enums\Helpdesk\MessageTypes,
     *     author_organization_helpdesk_teammate_id?: string|null,
     *     content?: string|null,
     *     content_type?: 'text'|'html'|\Enlivy\Enums\Helpdesk\MessageContentTypes|null,
     *     attachment_ids?: array<string>|null,
     *     deliver_email?: bool,
     *     waiting_on?: 'team'|null,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params In some cases:
     * - `waiting_on` is refused unless `type` is `outgoing`
     */
    public function create(string $conversationId, array $params, ?RequestOptions $opts = null): HelpdeskConversationMessage
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var HelpdeskConversationMessage */
        return $this->request('POST', $this->orgPath($orgId, "helpdesk/conversations/{$this->segment($conversationId)}/messages"), $params, $opts);
    }

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function redact(string $conversationId, string $messageId, array $params = [], ?RequestOptions $opts = null): HelpdeskConversationMessage
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var HelpdeskConversationMessage */
        return $this->request('POST', $this->orgPath($orgId, "helpdesk/conversations/{$this->segment($conversationId)}/messages/{$this->segment($messageId)}/redact"), $params, $opts);
    }
}
