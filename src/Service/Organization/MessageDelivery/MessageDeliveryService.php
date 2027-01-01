<?php

declare(strict_types=1);

namespace Enlivy\Service\Organization\MessageDelivery;

use Enlivy\Collection;
use Enlivy\Organization\MessageDelivery;
use Enlivy\Service\AbstractService;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Service\Concern\HasIncludes;
use Enlivy\Util\RequestOptions;

/**
 * Every email and text an organization sent, with what the provider reported.
 */
class MessageDeliveryService extends AbstractService
{
    use HasIncludes;
    use HasFilters;

    protected const string RESOURCE = 'message-deliveries';
    protected const ?string RESOURCE_CLASS = MessageDelivery::class;

    public const array AVAILABLE_INCLUDES = [];

    public const array AVAILABLE_FILTERS = [
        'channel',
        'purpose',
        'status',
        'subject_type',
        'subject_id',
        'notification_log_type',
        'notification_log_id',
        'dispatch_id',
        'organization_api_credential_id',
    ];

    /**
     * @param array{
     *     channel?: 'email'|'sms'|\Enlivy\Enums\MessageDelivery\MessageChannels,
     *     purpose?: string,
     *     status?: 'pending'|'accepted'|'sent'|'delivered'|'undelivered'|'failed'|'unknown'|'bounced'|'complained'
     *         |'suppressed'|\Enlivy\Enums\MessageDelivery\MessageDeliveryStatuses,
     *     subject_type?: string,
     *     subject_id?: string,
     *     notification_log_type?: 'notification'|'invoice'|'proposal'|'report'|'contract_signature'
     *         |\Enlivy\Enums\MessageDelivery\NotificationLogKinds,
     *     notification_log_id?: string,
     *     dispatch_id?: string,
     *     organization_api_credential_id?: string,
     *     limit?: int,
     *     page?: int,
     *     organization_id?: string|null,
     * } $params In some cases:
     * - `subject_type` is required with `subject_id`
     * - `notification_log_type` is required with `notification_log_id`
     * @return Collection<MessageDelivery>
     */
    public function list(array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params);
        $this->validateFilters($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<MessageDelivery> */
        return $this->requestCollection('GET', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }
}
