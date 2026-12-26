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
