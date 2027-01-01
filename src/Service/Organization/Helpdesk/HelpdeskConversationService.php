<?php

declare(strict_types=1);

namespace Enlivy\Service\Organization\Helpdesk;

use Enlivy\Collection;
use Enlivy\EnlivyObject;
use Enlivy\Organization\HelpdeskConversation;
use Enlivy\Organization\HelpdeskConversationRead;
use Enlivy\Service\AbstractService;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Service\Concern\HasIncludes;
use Enlivy\Service\Concern\HasRecordRestore;
use Enlivy\Service\Concern\HasTagging;
use Enlivy\Util\RequestOptions;

/**
 * A thread on the desk, whichever channel it arrived on.
 *
 * State is derived rather than stored, so there is no status field to write: use the verbs.
 *
 * @method HelpdeskConversation restore(string $id, array $params = [], ?RequestOptions $opts = null)
 */
class HelpdeskConversationService extends AbstractService
{
    use HasRecordRestore;
    use HasTagging;
    use HasIncludes;
    use HasFilters;

    protected const string RESOURCE = 'helpdesk/conversations';
    protected const ?string RESOURCE_CLASS = HelpdeskConversation::class;

    public const array AVAILABLE_INCLUDES = [
        'organization',
        'inbox',
        'organization_project',
        'visitor',
        'assigned_teammate',
        'team',
        'contact_organization_user',
        'contact_organization_prospect',
        'messages',
        'attachments',
        'participants',
        'reads',
        'merged_into',
        'continued_from',
        'tag_ids',
        'deleted_by_user',
        'lifecycle',
        'engagement_email',
    ];

    public const array AVAILABLE_FILTERS = [
        'state',
        'organization_helpdesk_inbox_id',
        'assigned_organization_helpdesk_teammate_id',
        'organization_helpdesk_team_id',
        'assignment',
        'waiting_on',
        'reply_due',
        'has_unread',
        'priority',
        'source',
        'contact_email',
        'contact_organization_user_id',
        'contact_organization_prospect_id',
        'organization_project_id',
    ];

    /**
     * @param array{
     *     ids?: string|array<string>,
     *     deleted?: -1|0|1,
     *     state?: 'open'|'pending'|'snoozed'|'resolved'|'closed'|'spam'|\Enlivy\Enums\Helpdesk\ConversationStates,
     *     organization_helpdesk_inbox_id?: string,
     *     assigned_organization_helpdesk_teammate_id?: string,
     *     organization_helpdesk_team_id?: string,
     *     assignment?: 'mine'|'unassigned'|'all',
     *     waiting_on?: 'team'|'customer'|\Enlivy\Enums\Helpdesk\ConversationWaitingOnParties,
     *     reply_due?: 'due_soon'|'overdue'|\Enlivy\Enums\Helpdesk\ReplyDues,
     *     priority?: 'none'|'low'|'medium'|'high'|'urgent'|\Enlivy\Enums\Helpdesk\ConversationPriorities,
     *     source?: 'widget'|'email'|'portal'|'api'|\Enlivy\Enums\Helpdesk\ConversationSources,
     *     contact_email?: string,
     *     contact_organization_user_id?: string,
     *     contact_organization_prospect_id?: string,
     *     organization_project_id?: string,
     *     tag_ids?: string|array<string>,
     *     has_unread?: bool,
     *     include_meta?: 'navigation'|'navigation_by_state'|'navigation_by_assignment'|'navigation_by_waiting_on'
     *         |'navigation_by_teammate'|'navigation_by_team'|array<'navigation'|'navigation_by_state'
     *         |'navigation_by_assignment'|'navigation_by_waiting_on'|'navigation_by_teammate'|'navigation_by_team'>,
     *     q_in?: array<string>,
     *     q?: string,
     *     limit?: int,
     *     page?: int,
     *     order_by?: string,
     *     order?: 'asc'|'desc',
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
        return $this->requestCollection('GET', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function retrieve(string $id, array $params = [], ?RequestOptions $opts = null): HelpdeskConversation
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var HelpdeskConversation */
        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts);
    }

    /**
     * @param array{
     *     organization_helpdesk_inbox_id: string,
     *     organization_project_id?: string|null,
     *     assigned_organization_helpdesk_teammate_id?: string|null,
     *     contact_organization_user_id?: string|null,
     *     contact_organization_prospect_id?: string|null,
     *     contact_name?: string|null,
     *     contact_email?: string|null,
     *     subject?: string|null,
     *     locale?: string|null,
     *     priority?: 'none'|'low'|'medium'|'high'|'urgent'|\Enlivy\Enums\Helpdesk\ConversationPriorities|null,
     *     message?: array{
     *         type?: 'outgoing'|'note'|\Enlivy\Enums\Helpdesk\MessageTypes|null,
     *         author_organization_helpdesk_teammate_id?: string|null,
     *         content?: string|null,
     *         content_type?: 'text'|'html'|\Enlivy\Enums\Helpdesk\MessageContentTypes|null,
     *         attachment_ids?: array<string>|null,
     *     }|null,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     */
    public function create(array $params, ?RequestOptions $opts = null): HelpdeskConversation
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var HelpdeskConversation */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /**
     * @param array{
     *     organization_project_id?: string|null,
     *     contact_organization_user_id?: string|null,
     *     contact_organization_prospect_id?: string|null,
     *     contact_name?: string|null,
     *     contact_email?: string|null,
     *     subject?: string|null,
     *     locale?: string|null,
     *     priority?: 'none'|'low'|'medium'|'high'|'urgent'|\Enlivy\Enums\Helpdesk\ConversationPriorities,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     */
    public function update(string $id, array $params, ?RequestOptions $opts = null): HelpdeskConversation
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var HelpdeskConversation */
        return $this->request('PUT', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts);
    }

    /**
     * The desk answers a delete with a status envelope rather than the deleted row.
     *
     * @param array{organization_id?: string|null} $params
     */
    public function delete(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('DELETE', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts, EnlivyObject::class);
    }

    /**
     * @param array{
     *     organization_helpdesk_team_id?: string|null,
     *     organization_helpdesk_teammate_id?: string,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params In some cases:
     * - `organization_helpdesk_teammate_id` is required without `organization_helpdesk_team_id`
     */
    public function assign(string $id, array $params, ?RequestOptions $opts = null): HelpdeskConversation
    {
        return $this->action('assign', $id, $params, $opts);
    }

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function unassign(string $id, array $params = [], ?RequestOptions $opts = null): HelpdeskConversation
    {
        return $this->action('unassign', $id, $params, $opts);
    }

    /**
     * @param array{
     *     snoozed_until: string,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     */
    public function snooze(string $id, array $params, ?RequestOptions $opts = null): HelpdeskConversation
    {
        return $this->action('snooze', $id, $params, $opts);
    }

    /**
     * Sets who owes the next reply, `team` or `customer`, until the next written message.
     *
     * @param array{
     *     waiting_on: 'team'|'customer'|\Enlivy\Enums\Helpdesk\ConversationWaitingOnParties,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     */
    public function setWaitingOn(string $id, array $params, ?RequestOptions $opts = null): HelpdeskConversation
    {
        return $this->action('waiting-on', $id, $params, $opts);
    }

    /**
     * One action over up to 100 conversations: `ids` and `action` (assign, unassign, resolve, close,
     * reopen, snooze, waiting_on, priority) with that action's own fields. One refusal does not stop
     * the rest; `results` names every id with `ok`, `failed` or `not_found`.
     *
     * @param array{
     *     ids: array<string>,
     *     action: 'assign'|'unassign'|'resolve'|'close'|'reopen'|'snooze'|'waiting_on'|'priority',
     *     organization_helpdesk_teammate_id?: string|null,
     *     organization_helpdesk_team_id?: string|null,
     *     snoozed_until?: string|null,
     *     waiting_on?: 'team'|'customer'|\Enlivy\Enums\Helpdesk\ConversationWaitingOnParties|null,
     *     priority?: 'none'|'low'|'medium'|'high'|'urgent'|\Enlivy\Enums\Helpdesk\ConversationPriorities|null,
     *     organization_id?: string|null,
     * } $params In some cases:
     * - `organization_helpdesk_teammate_id` is required when `action` is `assign`, without
     *   `organization_helpdesk_team_id`
     * - `snoozed_until` is required when `action` is `snooze`
     * - `waiting_on` is required when `action` is `waiting_on`
     * - `priority` is required when `action` is `priority`
     */
    public function bulk(array $params, ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . '/bulk'), $params, $opts, EnlivyObject::class);
    }

    /**
     * Waits on the team that started in a period, whether the reply target was met and how long
     * replies took; `group_by` is `inbox`, `team`, `teammate` or `priority`.
     *
     * @param array{
     *     from?: string,
     *     to?: string,
     *     group_by?: 'inbox'|'team'|'teammate'|'priority',
     *     organization_helpdesk_inbox_id?: string,
     *     organization_helpdesk_team_id?: string,
     *     assigned_organization_helpdesk_teammate_id?: string,
     *     days?: int,
     *     organization_id?: string|null,
     * } $params
     */
    public function replyPerformance(array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, 'helpdesk/conversations/analytics/reply-performance'), $params, $opts, EnlivyObject::class);
    }

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function resolve(string $id, array $params = [], ?RequestOptions $opts = null): HelpdeskConversation
    {
        return $this->action('resolve', $id, $params, $opts);
    }

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function close(string $id, array $params = [], ?RequestOptions $opts = null): HelpdeskConversation
    {
        return $this->action('close', $id, $params, $opts);
    }

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function reopen(string $id, array $params = [], ?RequestOptions $opts = null): HelpdeskConversation
    {
        return $this->action('reopen', $id, $params, $opts);
    }

    /**
     * Withholds the attachments and tells the sender nothing.
     *
     * @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params
     */
    public function markSpam(string $id, array $params = [], ?RequestOptions $opts = null): HelpdeskConversation
    {
        return $this->action('spam', $id, $params, $opts);
    }

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function unmarkSpam(string $id, array $params = [], ?RequestOptions $opts = null): HelpdeskConversation
    {
        return $this->action('not-spam', $id, $params, $opts);
    }

    /**
     * Blocks the contact's address, or their whole domain with `whole_domain`, and marks the
     * thread as spam.
     *
     * @param array{
     *     whole_domain?: bool,
     *     reason?: string|null,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     */
    public function blockSender(string $id, array $params = [], ?RequestOptions $opts = null): HelpdeskConversation
    {
        return $this->action('block-sender', $id, $params, $opts);
    }

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function promoteProspect(string $id, array $params = [], ?RequestOptions $opts = null): HelpdeskConversation
    {
        return $this->action('prospect', $id, $params, $opts);
    }

    /**
     * Fold this thread into another. The merged one stays as a closed stub, so old links resolve.
     *
     * @param array{
     *     organization_helpdesk_conversation_id: string,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     */
    public function merge(string $id, array $params, ?RequestOptions $opts = null): HelpdeskConversation
    {
        return $this->action('merge', $id, $params, $opts);
    }

    /**
     * Answers with the read row, not the conversation.
     *
     * @param array{organization_helpdesk_conversation_message_id: string, organization_id?: string|null} $params
     */
    public function markRead(string $id, array $params, ?RequestOptions $opts = null): HelpdeskConversationRead
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var HelpdeskConversationRead */
        return $this->request(
            'POST',
            $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/read"),
            $params,
            $opts,
            HelpdeskConversationRead::class,
        );
    }

    /**
     * Clears only the caller's own read watermark, so the whole thread reads unread for them alone.
     *
     * @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params
     */
    public function markUnread(string $id, array $params = [], ?RequestOptions $opts = null): HelpdeskConversation
    {
        return $this->action('unread', $id, $params, $opts);
    }

    /**
     * Answers 204, so there is nothing to read back.
     *
     * @param array{is_typing: bool, organization_id?: string|null} $params
     */
    public function typing(string $id, array $params, ?RequestOptions $opts = null): void
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        $this->client->getRequestor()->requestPage('POST', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/typing"), $params, $opts);
    }

    /**
     * Who is currently on this thread, each side with when it was last seen.
     *
     * @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params
     */
    public function presence(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/presence"), $params, $opts, EnlivyObject::class);
    }

    private function action(string $verb, string $id, array $params, ?RequestOptions $opts): HelpdeskConversation
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var HelpdeskConversation */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/{$verb}"), $params, $opts);
    }
}
