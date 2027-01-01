<?php

declare(strict_types=1);

namespace Enlivy\Service\Organization\Helpdesk;

use Enlivy\DownloadedFile;
use Enlivy\EnlivyObject;
use Enlivy\Organization\HelpdeskConversationAttachment;
use Enlivy\Service\AbstractService;
use Enlivy\Service\Concern\HasIncludes;
use Enlivy\Util\RequestOptions;

/**
 * Files on a thread. Uploads are multipart, with the file under `file`.
 *
 * A file can be staged before the conversation exists — `stage()` returns a row whose id is then
 * passed as one of `attachment_ids` when the conversation or message is created.
 *
 * @phpstan-type StageFields array{
 *     file: \CURLFile|\CURLStringFile,
 *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
 *     organization_id?: string|null,
 * }
 */
class HelpdeskConversationAttachmentService extends AbstractService
{
    use HasIncludes;

    protected const ?string RESOURCE_CLASS = HelpdeskConversationAttachment::class;

    public const array AVAILABLE_INCLUDES = [
        'organization',
        'conversation',
        'message',
        'visitor',
        'uploaded_by_user',
    ];

    /**
     * Staged rows are swept if nothing claims them, so submit within the day.
     *
     * @param StageFields $params
     */
    public function stage(array $params, ?RequestOptions $opts = null): HelpdeskConversationAttachment
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var HelpdeskConversationAttachment */
        return $this->request('POST', $this->orgPath($orgId, 'helpdesk/attachments'), $params, $opts);
    }

    /** @param StageFields $params */
    public function create(string $conversationId, array $params, ?RequestOptions $opts = null): HelpdeskConversationAttachment
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var HelpdeskConversationAttachment */
        return $this->request('POST', $this->orgPath($orgId, "helpdesk/conversations/{$this->segment($conversationId)}/attachments"), $params, $opts);
    }

    /** @param array{organization_id?: string|null} $params */
    public function download(string $conversationId, string $attachmentId, array $params = [], ?RequestOptions $opts = null): DownloadedFile
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->requestRaw('GET', $this->orgPath($orgId, "helpdesk/conversations/{$this->segment($conversationId)}/attachments/{$this->segment($attachmentId)}/download"), $params, $opts);
    }

    /** @param array{organization_id?: string|null} $params */
    public function delete(string $conversationId, string $attachmentId, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('DELETE', $this->orgPath($orgId, "helpdesk/conversations/{$this->segment($conversationId)}/attachments/{$this->segment($attachmentId)}"), $params, $opts, EnlivyObject::class);
    }
}
