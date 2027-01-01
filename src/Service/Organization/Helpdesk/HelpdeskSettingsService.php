<?php

declare(strict_types=1);

namespace Enlivy\Service\Organization\Helpdesk;

use Enlivy\Organization\HelpdeskSettings;
use Enlivy\Service\AbstractService;
use Enlivy\Service\Concern\HasIncludes;
use Enlivy\Util\RequestOptions;

/**
 * Desk-wide defaults, one row per organization. Reading it creates it, so there is no id and it
 * never answers a 404. An inbox that sets the same field wins over what is here.
 */
class HelpdeskSettingsService extends AbstractService
{
    use HasIncludes;

    protected const string RESOURCE = 'helpdesk/settings';
    protected const ?string RESOURCE_CLASS = HelpdeskSettings::class;

    public const array AVAILABLE_INCLUDES = [
        'organization',
        'inbox_defaults',
    ];

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function retrieve(array $params = [], ?RequestOptions $opts = null): HelpdeskSettings
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var HelpdeskSettings */
        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /**
     * @param array{
     *     close_after_resolved_days?: int,
     *     inactivity_reminder_days?: int|null,
     *     auto_resolve_after_days?: int|null,
     *     reply_target_hours?: int|null,
     *     reply_target_urgent_hours?: int|null,
     *     reply_target_high_hours?: int|null,
     *     reply_target_clock?: 'calendar'|'working_hours'|\Enlivy\Enums\Helpdesk\ReplyTargetClocks,
     *     timezone?: string|null,
     *     working_hours?: array<mixed>|null,
     *     notification_preferences?: array<bool|null>|null,
     *     visitor_event_retention_days?: int|null,
     *     visitor_retention_days?: int|null,
     *     inactivity_reminder_message_lang_map?: array<string, mixed>|null,
     *     auto_resolved_message_lang_map?: array<string, mixed>|null,
     *     welcome_title_lang_map?: array<string, mixed>|null,
     *     welcome_description_lang_map?: array<string, mixed>|null,
     *     success_title_lang_map?: array<string, mixed>|null,
     *     success_description_lang_map?: array<string, mixed>|null,
     *     out_of_office_message_lang_map?: array<string, mixed>|null,
     *     sender_name_lang_map?: array<string, mixed>|null,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     */
    public function update(array $params, ?RequestOptions $opts = null): HelpdeskSettings
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var HelpdeskSettings */
        return $this->request('PUT', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }
}
