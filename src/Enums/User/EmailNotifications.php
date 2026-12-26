<?php

declare(strict_types=1);

namespace Enlivy\Enums\User;

use Enlivy\Enums\Concern\EnumValues;

enum EmailNotifications: string
{
    use EnumValues;

    case WEEKLY_RECAP = 'weekly_recap';
    case TASK_ASSIGNED = 'task_assigned';
    case TASK_COMPLETED = 'task_completed';
    case TASKS_DUE_DIGEST = 'tasks_due_digest';
    case PROPOSAL_VIEWED = 'proposal_viewed';
    case PROPOSAL_ACCEPTED = 'proposal_accepted';
    case PROPOSAL_REJECTED = 'proposal_rejected';
    case PROPOSAL_EXPIRED = 'proposal_expired';
    case PROPOSAL_CONTRACT_GENERATED = 'proposal_contract_generated';
}
