<?php

declare(strict_types=1);

namespace Enlivy\Service\Organization\Task;

use Enlivy\Collection;
use Enlivy\EnlivyObject;
use Enlivy\Organization\Notification;
use Enlivy\Organization\Task;
use Enlivy\Organization\TaskBoardColumn;
use Enlivy\Organization\TaskFeedEntry;
use Enlivy\Organization\TaskParticipant;
use Enlivy\Service\AbstractService;
use Enlivy\Service\Concern\HasEventTrails;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Service\Concern\HasIncludes;
use Enlivy\Service\Concern\HasRecordRestore;
use Enlivy\Service\Concern\HasTagging;
use Enlivy\Util\RequestOptions;

/**
 * A task's status follows the type of the stage it sits on, so there is no status field to
 * write: move the task, or use `complete()`, `cancel()` and `reopen()`.
 *
 * @phpstan-type LinkFields array{
 *     organization_taskable_type: 'invoice'|'prospect'|'file'|'task',
 *     organization_taskable_id: string,
 *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
 *     organization_id?: string|null,
 * }
 * @method Task restore(string $id, array $params = [], ?RequestOptions $opts = null)
 */
class TaskService extends AbstractService
{
    use HasRecordRestore;
    use HasEventTrails;
    use HasTagging;
    use HasIncludes;
    use HasFilters;

    protected const string RESOURCE = 'tasks';
    protected const ?string RESOURCE_CLASS = Task::class;

    public const array AVAILABLE_INCLUDES = [
        'created_by_organization_user',
        'completed_by_organization_user',
        'cancelled_by_organization_user',
        'deleted_by_user',
        'organization',
        'parent_organization_task',
        'organization_project',
        'organization_task_stage',
        'organization_task_participants',
        'organization_invoices',
        'organization_prospects',
        'related_organization_tasks',
        'organization_files',
        'tag_ids',
    ];

    public const array AVAILABLE_FILTERS = [
        'title',
        'content',
        'status',
        'organization_task_stage_id',
        'parent_organization_task_id',
        'is_subtask',
        'unplaced',
        'organization_project_id',
        'without_project',
        'assignee_organization_user_id',
        'participant_organization_user_id',
        'created_by_organization_user_id',
        'due_at_from',
        'due_at_to',
        'completed_at_from',
        'organization_invoice_id',
        'organization_prospect_id',
        'related_organization_task_id',
        'organization_file_id',
    ];

    public const array PARTICIPANT_INCLUDES = [
        'organization_user',
        'assigned_by_organization_user',
    ];

    public const array BOARD_FILTERS = [
        'status',
        'organization_project_id',
        'without_project',
        'assignee_organization_user_id',
        'participant_organization_user_id',
        'created_by_organization_user_id',
        'due_at_from',
        'due_at_to',
        'completed_at_from',
        'organization_invoice_id',
        'organization_prospect_id',
        'organization_file_id',
        'related_organization_task_id',
    ];

    public const array FEED_INCLUDES = [
        'comment',
        'event',
        'comment.author_organization_user',
        'event.changes',
        'event.actor_organization_user',
    ];

    public const array NOTIFICATION_INCLUDES = [
        'organization',
        'sent_to_organization_user',
        'sent_by_user',
        'subjects',
        'message_deliveries',
    ];

    public const array FEED_FILTERS = [
        'cursor',
    ];

    /**
     * @param array{
     *     deleted?: -1|0|1,
     *     ids?: string|array<string>,
     *     title?: string,
     *     content?: string,
     *     organization_task_stage_id?: string,
     *     parent_organization_task_id?: string,
     *     is_subtask?: bool,
     *     unplaced?: bool,
     *     status?: 'not_started'|'in_progress'|'waiting'|'completed'|'cancelled'|\Enlivy\Enums\Task\TaskStatuses
     *         |array<'not_started'|'in_progress'|'waiting'|'completed'|'cancelled'|\Enlivy\Enums\Task\TaskStatuses>,
     *     organization_project_id?: string,
     *     without_project?: bool,
     *     assignee_organization_user_id?: string,
     *     participant_organization_user_id?: string,
     *     created_by_organization_user_id?: string,
     *     due_at_from?: string,
     *     due_at_to?: string,
     *     completed_at_from?: string,
     *     organization_invoice_id?: string,
     *     organization_prospect_id?: string,
     *     organization_file_id?: string,
     *     related_organization_task_id?: string,
     *     q_in?: string|array<string>,
     *     q?: string,
     *     limit?: int,
     *     page?: int,
     *     order_by?: string,
     *     order?: 'asc'|'desc',
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     * @return Collection<Task>
     */
    public function list(array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params);
        $this->validateFilters($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<Task> */
        return $this->requestCollection('GET', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /**
     * Stages in board order, led by a column for open tasks with no stage when there are any. Page
     * a column through `list()` with the same filters, its stage (or `unplaced`) and `order_by=board`.
     *
     * @param array{
     *     q?: string,
     *     status?: 'not_started'|'in_progress'|'waiting'|'completed'|'cancelled'|\Enlivy\Enums\Task\TaskStatuses
     *         |array<'not_started'|'in_progress'|'waiting'|'completed'|'cancelled'|\Enlivy\Enums\Task\TaskStatuses>,
     *     organization_project_id?: string,
     *     without_project?: bool,
     *     assignee_organization_user_id?: string,
     *     participant_organization_user_id?: string,
     *     created_by_organization_user_id?: string,
     *     due_at_from?: string,
     *     due_at_to?: string,
     *     completed_at_from?: string,
     *     organization_invoice_id?: string,
     *     organization_prospect_id?: string,
     *     organization_file_id?: string,
     *     related_organization_task_id?: string,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     * @return Collection<TaskBoardColumn>
     */
    public function board(array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params);
        $this->validateFilters($params, self::BOARD_FILTERS);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<TaskBoardColumn> */
        return $this->requestCollection('GET', $this->orgPath($orgId, self::RESOURCE . '/board'), $params, $opts, TaskBoardColumn::class);
    }

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function retrieve(string $id, array $params = [], ?RequestOptions $opts = null): Task
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Task */
        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts);
    }

    /**
     * @param array{
     *     title: string,
     *     content?: string|null,
     *     organization_project_id?: string|null,
     *     requested_report_schema_id?: string|null,
     *     parent_organization_task_id?: string|null,
     *     organization_task_stage_id?: string|null,
     *     due_at?: string|null,
     *     assignee_organization_user_ids?: array<string>,
     *     organization_invoice_ids?: array<string>,
     *     organization_prospect_ids?: array<string>,
     *     organization_file_ids?: array<string>,
     *     related_organization_task_ids?: array<string>,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params In some cases:
     * - `organization_project_id` and `organization_task_stage_id` are refused with `parent_organization_task_id`
     */
    public function create(array $params, ?RequestOptions $opts = null): Task
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Task */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /**
     * Each id list sent, assignees or links, replaces that list whole.
     *
     * @param array{
     *     title?: string,
     *     content?: string|null,
     *     organization_project_id?: string|null,
     *     requested_report_schema_id?: string|null,
     *     parent_organization_task_id?: string|null,
     *     organization_task_stage_id?: string|null,
     *     due_at?: string|null,
     *     assignee_organization_user_ids?: array<string>,
     *     organization_invoice_ids?: array<string>,
     *     organization_prospect_ids?: array<string>,
     *     organization_file_ids?: array<string>,
     *     related_organization_task_ids?: array<string>,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params In some cases:
     * - `organization_project_id` and `organization_task_stage_id` are refused with `parent_organization_task_id`
     */
    public function update(string $id, array $params, ?RequestOptions $opts = null): Task
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Task */
        return $this->request('PUT', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts);
    }

    /**
     * Takes the subtasks with it, and answers with a status envelope rather than the task.
     *
     * @param array{organization_id?: string|null} $params
     */
    public function delete(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('DELETE', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts, EnlivyObject::class);
    }

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function complete(string $id, array $params = [], ?RequestOptions $opts = null): Task
    {
        return $this->action('POST', 'complete', $id, $params, $opts);
    }

    /**
     * `cancel_reason` is `no_longer_needed` or `duplicate`. Open subtasks are cancelled too, as
     * `parent_cancelled`.
     *
     * @param array{
     *     cancel_reason: 'no_longer_needed'|'duplicate',
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     */
    public function cancel(string $id, array $params, ?RequestOptions $opts = null): Task
    {
        return $this->action('POST', 'cancel', $id, $params, $opts);
    }

    /**
     * Without `organization_task_stage_id` the task goes to the first `not_started` stage.
     *
     * @param array{
     *     organization_task_stage_id?: string|null,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     */
    public function reopen(string $id, array $params = [], ?RequestOptions $opts = null): Task
    {
        return $this->action('POST', 'reopen', $id, $params, $opts);
    }

    /**
     * `organization_task_stage_id` is required, even within the same stage. Name the neighbors
     * the card lands between, or `place` it at the `top` or `bottom`.
     *
     * @param array{
     *     organization_task_stage_id: string,
     *     place?: 'top'|'bottom'|null,
     *     previous_organization_task_id?: string|null,
     *     next_organization_task_id?: string|null,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params In some cases:
     * - `place` is refused with `previous_organization_task_id` or `next_organization_task_id`
     */
    public function moveOnBoard(string $id, array $params, ?RequestOptions $opts = null): Task
    {
        return $this->action('PUT', 'board-position', $id, $params, $opts);
    }

    /**
     * `notifications_enabled` switches the task's emails; it is how an assignee, who cannot
     * `unfollow()`, goes quiet. See `PARTICIPANT_INCLUDES`.
     *
     * @param array{
     *     notifications_enabled?: bool,
     *     include?: string|array<value-of<self::PARTICIPANT_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     */
    public function follow(string $id, array $params = [], ?RequestOptions $opts = null): TaskParticipant
    {
        $this->validateIncludes($params, self::PARTICIPANT_INCLUDES);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var TaskParticipant */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/follow"), $params, $opts, TaskParticipant::class);
    }

    /** @param array{organization_id?: string|null} $params */
    public function unfollow(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('DELETE', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/follow"), $params, $opts, EnlivyObject::class);
    }

    /**
     * Comments and trail events, oldest first, each already carrying its author or its changes
     * and actor. Paged by cursor: pass `getMeta()['next_cursor']` back as `cursor`.
     *
     * @param array{
     *     cursor?: string,
     *     limit?: int,
     *     include?: string|array<value-of<self::FEED_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     * @return Collection<TaskFeedEntry>
     */
    public function feed(string $id, array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params, self::FEED_INCLUDES);
        $this->validateFilters($params, self::FEED_FILTERS);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<TaskFeedEntry> */
        return $this->requestCollection('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/feed"), $params, $opts, TaskFeedEntry::class);
    }

    /**
     * Takes `NotificationService::AVAILABLE_INCLUDES`.
     *
     * @param array{
     *     limit?: int,
     *     page?: int,
     *     include?: string|array<value-of<self::NOTIFICATION_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     * @return Collection<Notification>
     */
    public function notifications(string $id, array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params, self::NOTIFICATION_INCLUDES);
        $this->validateFilters($params, []);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<Notification> */
        return $this->requestCollection('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/notifications"), $params, $opts, Notification::class);
    }

    /**
     * Link one record, `organization_taskable_type` and `organization_taskable_id`, and leave the other links as
     * they are.
     *
     * @param LinkFields $params
     */
    public function link(string $id, array $params, ?RequestOptions $opts = null): Task
    {
        return $this->action('POST', 'link', $id, $params, $opts);
    }

    /** @param LinkFields $params */
    public function unlink(string $id, array $params, ?RequestOptions $opts = null): Task
    {
        return $this->action('POST', 'unlink', $id, $params, $opts);
    }

    /**
     * Keep a task you owe out of your morning digest until the day in `until`.
     *
     * @param array{
     *     until: string,
     *     include?: string|array<value-of<self::PARTICIPANT_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     */
    public function snooze(string $id, array $params, ?RequestOptions $opts = null): TaskParticipant
    {
        $this->validateIncludes($params, self::PARTICIPANT_INCLUDES);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var TaskParticipant */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/snooze"), $params, $opts, TaskParticipant::class);
    }

    /** @param array{organization_id?: string|null} $params */
    public function unsnooze(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('DELETE', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/snooze"), $params, $opts, EnlivyObject::class);
    }

    private function action(string $method, string $verb, string $id, array $params, ?RequestOptions $opts): Task
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Task */
        return $this->request($method, $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/{$verb}"), $params, $opts);
    }
}
