<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;

/**
 * @property string $id
 * @property string $organization_id
 * @property string $email
 * @property string|null $organization_user_id
 * @property string|null $organization_prospect_id
 * @property string|null $opted_out_all_at
 * @property array|null $opted_out_lists
 * @property string $source
 * @property string|null $organization_notification_id
 * @property string $created_at
 * @property string $updated_at
 */
class EngagementOptOut extends ApiResource
{
    public const ?string OBJECT_NAME = 'engagement_opt_out';
}
