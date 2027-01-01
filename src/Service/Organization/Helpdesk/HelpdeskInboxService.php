<?php

declare(strict_types=1);

namespace Enlivy\Service\Organization\Helpdesk;

use Enlivy\Collection;
use Enlivy\EnlivyObject;
use Enlivy\Organization\HelpdeskInbox;
use Enlivy\Service\AbstractService;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Service\Concern\HasIncludes;
use Enlivy\Service\Concern\HasRecordRestore;
use Enlivy\Util\RequestOptions;

/** @method HelpdeskInbox restore(string $id, array $params = [], ?RequestOptions $opts = null) */
class HelpdeskInboxService extends AbstractService
{
    use HasRecordRestore;
    use HasIncludes;
    use HasFilters;
    protected const string RESOURCE = 'helpdesk/inboxes';
    protected const ?string RESOURCE_CLASS = HelpdeskInbox::class;

    public const array AVAILABLE_INCLUDES = [
        'organization',
        'organization_project',
        'owner_teammate',
        'default_teammate',
        'team',
        'organization_api_credential',
        'deleted_by_user',
    ];

    public const array AVAILABLE_FILTERS = [
        'is_active',
        'organization_project_id',
    ];

    /**
     * @param array{
     *     ids?: string|array<string>,
     *     deleted?: -1|0|1,
     *     is_active?: bool,
     *     organization_project_id?: string,
     *     include_meta?: 'navigation'|array<'navigation'>,
     *     q_in?: array<string>,
     *     q?: string,
     *     limit?: int,
     *     page?: int,
     *     order_by?: string,
     *     order?: 'asc'|'desc',
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     * @return Collection<HelpdeskInbox>
     */
    public function list(array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params);
        $this->validateFilters($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<HelpdeskInbox> */
        return $this->requestCollection('GET', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function retrieve(string $id, array $params = [], ?RequestOptions $opts = null): HelpdeskInbox
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var HelpdeskInbox */
        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts);
    }

    /**
     * @param array{
     *     name: string,
     *     number_prefix: string,
     *     organization_project_id?: string|null,
     *     organization_helpdesk_team_id?: string|null,
     *     owner_organization_helpdesk_teammate_id?: string|null,
     *     default_organization_helpdesk_teammate_id?: string|null,
     *     organization_api_credential_id?: string|null,
     *     display_name?: string|null,
     *     welcome_title_lang_map?: array<string, mixed>|null,
     *     welcome_description_lang_map?: array<string, mixed>|null,
     *     success_title_lang_map?: array<string, mixed>|null,
     *     success_description_lang_map?: array<string, mixed>|null,
     *     auto_response_chat_lang_map?: array<string, mixed>|null,
     *     auto_response_chat_delay_seconds?: int|null,
     *     auto_response_email_lang_map?: array<string, mixed>|null,
     *     out_of_office_message_lang_map?: array<string, mixed>|null,
     *     sender_name_lang_map?: array<string, mixed>|null,
     *     sender_email_address?: string|null,
     *     widget_origins?: array<string>|null,
     *     is_widget_enabled?: bool,
     *     is_widget_origin_restricted?: bool,
     *     locale?: string,
     *     locale_list?: array<string>|null,
     *     timezone?: string|null,
     *     working_hours?: array<mixed>|null,
     *     assignment_mode?: 'manual'|'default_teammate'|'round_robin'|\Enlivy\Enums\Helpdesk\AssignmentModes,
     *     expected_reply_time?: 'minutes'|'hours'|'day'|\Enlivy\Enums\Helpdesk\ExpectedReplyTimes|null,
     *     email_collect_mode?: 'never'|'outside_hours'|'always'|\Enlivy\Enums\Helpdesk\EmailCollectModes,
     *     email_style?: 'branded'|'plain'|\Enlivy\Enums\Helpdesk\EmailStyles,
     *     is_visitor_tracking_enabled?: bool,
     *     tracked_query_parameters?: array<string>|null,
     *     single_open_conversation_enabled?: bool,
     *     auto_response_enabled?: bool,
     *     is_quarantine_enabled?: bool,
     *     quarantine_score_threshold?: int|null,
     *     allow_messages_after_resolved?: bool,
     *     close_after_resolved_days?: int|null,
     *     inactivity_reminder_days?: int|null,
     *     auto_resolve_after_days?: int|null,
     *     reply_target_hours?: int|null,
     *     reply_target_urgent_hours?: int|null,
     *     reply_target_high_hours?: int|null,
     *     reply_target_clock?: 'calendar'|'working_hours'|\Enlivy\Enums\Helpdesk\ReplyTargetClocks|null,
     *     inactivity_reminder_message_lang_map?: array<string, mixed>|null,
     *     auto_resolved_message_lang_map?: array<string, mixed>|null,
     *     is_active?: bool,
     *     is_default?: bool,
     *     order?: int,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     */
    public function create(array $params, ?RequestOptions $opts = null): HelpdeskInbox
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var HelpdeskInbox */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /**
     * @param array{
     *     name?: string,
     *     number_prefix?: string,
     *     organization_project_id?: string|null,
     *     organization_helpdesk_team_id?: string|null,
     *     owner_organization_helpdesk_teammate_id?: string|null,
     *     default_organization_helpdesk_teammate_id?: string|null,
     *     organization_api_credential_id?: string|null,
     *     display_name?: string|null,
     *     welcome_title_lang_map?: array<string, mixed>|null,
     *     welcome_description_lang_map?: array<string, mixed>|null,
     *     success_title_lang_map?: array<string, mixed>|null,
     *     success_description_lang_map?: array<string, mixed>|null,
     *     auto_response_chat_lang_map?: array<string, mixed>|null,
     *     auto_response_chat_delay_seconds?: int|null,
     *     auto_response_email_lang_map?: array<string, mixed>|null,
     *     out_of_office_message_lang_map?: array<string, mixed>|null,
     *     sender_name_lang_map?: array<string, mixed>|null,
     *     sender_email_address?: string|null,
     *     widget_origins?: array<string>|null,
     *     is_widget_enabled?: bool,
     *     is_widget_origin_restricted?: bool,
     *     locale?: string,
     *     locale_list?: array<string>|null,
     *     timezone?: string|null,
     *     working_hours?: array<mixed>|null,
     *     assignment_mode?: 'manual'|'default_teammate'|'round_robin'|\Enlivy\Enums\Helpdesk\AssignmentModes,
     *     expected_reply_time?: 'minutes'|'hours'|'day'|\Enlivy\Enums\Helpdesk\ExpectedReplyTimes|null,
     *     email_collect_mode?: 'never'|'outside_hours'|'always'|\Enlivy\Enums\Helpdesk\EmailCollectModes,
     *     email_style?: 'branded'|'plain'|\Enlivy\Enums\Helpdesk\EmailStyles,
     *     is_visitor_tracking_enabled?: bool,
     *     tracked_query_parameters?: array<string>|null,
     *     single_open_conversation_enabled?: bool,
     *     auto_response_enabled?: bool,
     *     is_quarantine_enabled?: bool,
     *     quarantine_score_threshold?: int|null,
     *     allow_messages_after_resolved?: bool,
     *     close_after_resolved_days?: int|null,
     *     inactivity_reminder_days?: int|null,
     *     auto_resolve_after_days?: int|null,
     *     reply_target_hours?: int|null,
     *     reply_target_urgent_hours?: int|null,
     *     reply_target_high_hours?: int|null,
     *     reply_target_clock?: 'calendar'|'working_hours'|\Enlivy\Enums\Helpdesk\ReplyTargetClocks|null,
     *     inactivity_reminder_message_lang_map?: array<string, mixed>|null,
     *     auto_resolved_message_lang_map?: array<string, mixed>|null,
     *     is_active?: bool,
     *     is_default?: bool,
     *     order?: int,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     */
    public function update(string $id, array $params, ?RequestOptions $opts = null): HelpdeskInbox
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var HelpdeskInbox */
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
}
