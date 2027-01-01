<?php

declare(strict_types=1);

namespace Enlivy\Service\Organization\MessageDelivery;

use Enlivy\Collection;
use Enlivy\Organization\MessageSuppression;
use Enlivy\Service\AbstractService;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Service\Concern\HasIncludes;
use Enlivy\Util\RequestOptions;

/**
 * Addresses and numbers nothing is sent to anymore.
 */
class MessageSuppressionService extends AbstractService
{
    use HasIncludes;
    use HasFilters;

    protected const string RESOURCE = 'message-suppressions';
    protected const ?string RESOURCE_CLASS = MessageSuppression::class;

    public const array AVAILABLE_INCLUDES = [];

    public const array AVAILABLE_FILTERS = [
        'channel',
        'recipient',
    ];

    /**
     * @param array{
     *     channel?: 'email'|'sms'|\Enlivy\Enums\MessageDelivery\MessageChannels,
     *     recipient?: string,
     *     limit?: int,
     *     page?: int,
     *     organization_id?: string|null,
     * } $params
     * @return Collection<MessageSuppression>
     */
    public function list(array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params);
        $this->validateFilters($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<MessageSuppression> */
        return $this->requestCollection('GET', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /**
     * Sending to that recipient resumes.
     *
     * @param array{organization_id?: string|null} $params
     */
    public function delete(string $id, array $params = [], ?RequestOptions $opts = null): MessageSuppression
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var MessageSuppression */
        return $this->request('DELETE', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts);
    }
}
