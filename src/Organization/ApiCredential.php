<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;
use Enlivy\EnlivyObject;

/**
 * @property string $id
 * @property string $organization_id
 * @property string|null $organization_user_id
 * @property bool $is_default
 * @property bool $is_active_sender
 * @property string $name
 * @property string $service
 * @property bool $has_credentials
 * @property bool $receives
 * @property EnlivyObject|array|null $settings
 * @property string|null $account_identifier
 * @property string|null $site_url
 * @property string|null $supports
 * @property string|null $synced_since_at
 * @property string|null $last_synced_at
 * @property string|null $delivery_report_url
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property (EnlivyObject&object{data: mixed})|null $organization
 */
class ApiCredential extends ApiResource
{
    public const ?string OBJECT_NAME = 'api_credential';
}
