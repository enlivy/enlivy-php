<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;
use Enlivy\EnlivyObject;

/**
 * @property string $id
 * @property string $organization_id
 * @property string $organization_event_destination_id
 * @property string $event
 * @property array|null $includes
 * @property EnlivyObject|array{}|null $config
 */
class EventSubscription extends ApiResource
{
    public const ?string OBJECT_NAME = 'event_subscription';
}
