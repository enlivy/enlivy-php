<?php

declare(strict_types=1);

namespace Enlivy\Service;

use Enlivy\Collection;
use Enlivy\EnlivyObject;
use Enlivy\AiAgent;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Service\Concern\HasIncludes;
use Enlivy\Util\RequestOptions;

/**
 * AI Agent service (read-only).
 */
class AiAgentService extends AbstractService
{
    use HasIncludes;
    use HasFilters;

    protected const ?string RESOURCE_CLASS = AiAgent::class;

    public const array AVAILABLE_INCLUDES = [
        'deleted_by_user',
    ];

    public const array AVAILABLE_FILTERS = [];

    /**
     * @param array{
     *     deleted?: -1|0|1,
     *     limit?: int,
     *     page?: int,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     * } $params
     * @return Collection<AiAgent>
     */
    public function list(array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params);
        $this->validateFilters($params);

        /** @var Collection<AiAgent> */
        return $this->requestCollection('GET', '/ai-agents', $params, $opts);
    }

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>} $params */
    public function retrieve(string $id, array $params = [], ?RequestOptions $opts = null): AiAgent
    {
        $this->validateIncludes($params);

        /** @var AiAgent */
        return $this->request('GET', "/ai-agents/{$this->segment($id)}", $params, $opts);
    }

    /**
     * Run an AI agent with the given input.
     *
     * @param array{
     *     organization_id: string,
     *     input?: array<mixed>|null,
     *     instructions?: string|null,
     *     timezone?: string|null,
     *     organization_entity_id?: string,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     * } $params In some cases:
     * - `organization_entity_id` is required for an agent that reads a record
     */
    public function run(string $id, array $params, ?RequestOptions $opts = null): EnlivyObject
    {
        $this->validateIncludes($params);
        return $this->request('POST', "/ai-agents/{$this->segment($id)}/run", $params, $opts, EnlivyObject::class);
    }
}
