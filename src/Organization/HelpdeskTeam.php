<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;
use Enlivy\EnlivyObject;

/**
 * @property string $id
 * @property string $organization_id
 * @property string $name
 * @property string|null $description
 * @property int $member_count
 * @property int $lead_count
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property string|null $deleted_at
 * @property (EnlivyObject&object{data: mixed})|null $deleted_by_user
 * @property (EnlivyObject&object{data: mixed})|null $members
 * @property (EnlivyObject&object{data: mixed})|null $organization
 */
class HelpdeskTeam extends ApiResource
{
    public const ?string OBJECT_NAME = 'helpdesk_team';
}
