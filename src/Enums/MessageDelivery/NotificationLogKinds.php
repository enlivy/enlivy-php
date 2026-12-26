<?php

declare(strict_types=1);

namespace Enlivy\Enums\MessageDelivery;

use Enlivy\Enums\Concern\EnumValues;

enum NotificationLogKinds: string
{
    use EnumValues;

    case NOTIFICATION = 'notification';
    case INVOICE = 'invoice';
    case PROPOSAL = 'proposal';
    case REPORT = 'report';
    case CONTRACT_SIGNATURE = 'contract_signature';
}
