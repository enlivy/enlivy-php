<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;
use Enlivy\EnlivyObject;

/**
 * `signing_secret` is answered only by `create()` and `rotateSecret()`, and only when no
 * `recipient_key` was sent; with one, `sealed_signing_secret` carries it sealed. Every other read
 * leaves both null. An installed App's destination (`type` `app`) shows no address and no secret.
 *
 * @property string $id
 * @property string $organization_id
 * @property string|null $destination_url
 * @property string|null $signing_secret
 * @property EnlivyObject|array{}|null $sealed_signing_secret
 * @property string|null $signing_secret_rotated_at
 * @property bool $is_active
 * @property string $type
 * @property string|null $name
 * @property string|null $organization_app_installation_id
 * @property string|null $organization_api_credential_id
 * @property EnlivyObject|array|null $config
 * @property string|null $api_version The version its deliveries are written in
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property string|null $deleted_at
 * @property string|null $deleted_by_user_id
 * @property (EnlivyObject&object{data: mixed})|null $deleted_by_user
 * @property (EnlivyObject&object{data: mixed})|null $event_deliveries
 * @property mixed $event_subscriptions
 * @property (EnlivyObject&object{data: mixed})|null $organization
 */
class EventDestination extends ApiResource
{
    public const ?string OBJECT_NAME = 'event_destination';
}
