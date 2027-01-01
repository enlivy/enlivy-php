<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;
use Enlivy\EnlivyObject;

/**
 * @property string $organization_prospect_id
 * @property string $confidence
 * @property array $signals
 * @property array $blockers
 * @property int $organization_proposals_count
 * @property int $organization_prospect_activities_count
 * @property (EnlivyObject&object{data: mixed}) $organization_prospect
 */
class ProspectDuplicate extends ApiResource
{
    public const ?string OBJECT_NAME = 'prospect_duplicate';
}
