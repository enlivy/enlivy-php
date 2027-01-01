<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;
use Enlivy\EnlivyObject;

/**
 * @property string $id
 * @property string|null $organization_id
 * @property string|null $organization_prospect_stage_id
 * @property string|null $board_rank
 * @property string|null $linked_organization_user_id
 * @property string|null $assigned_organization_user_id
 * @property string|null $title
 * @property string|null $assigned_organization_project_id
 * @property string|null $first_name
 * @property string|null $last_name
 * @property string|null $company_name
 * @property string|null $email
 * @property string|null $country_code
 * @property string|null $phone_number
 * @property string|null $phone_number_country_code
 * @property array|null $links
 * @property string|null $source_type
 * @property string|null $source_channel
 * @property string|null $source_medium
 * @property string|null $source_campaign
 * @property string|null $source_term
 * @property string|null $source_content
 * @property string|null $source_click_id
 * @property string|null $source_referrer_organization_user_id
 * @property string|null $summary
 * @property float|string|null $budget A number; in the customer portal a decimal string
 * @property string|null $budget_currency
 * @property string|null $state_qualified_at
 * @property string|null $state_disqualified_at
 * @property string|null $state_disqualified_reason
 * @property string|null $state_won_at
 * @property string|null $state_lost_at
 * @property string|null $state_lost_reason
 * @property string|null $created_by_user_id
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property string|null $deleted_at
 * @property string|null $deleted_by_user_id
 * @property bool|null $is_own In the customer portal: whether it is assigned to the person who reads it
 * @property (EnlivyObject&object{data: mixed})|null $assigned_organization_project
 * @property (EnlivyObject&object{data: mixed})|null $assigned_organization_user
 * @property (EnlivyObject&object{data: mixed})|null $created_by_user
 * @property (EnlivyObject&object{data: mixed})|null $deleted_by_user
 * @property (EnlivyObject&object{data: mixed})|null $linked_organization_user
 * @property (EnlivyObject&object{data: mixed})|null $organization
 * @property (EnlivyObject&object{data: mixed})|null $organization_prospect_stage
 * @property (EnlivyObject&object{data: mixed})|null $organization_tasks
 * @property (EnlivyObject&object{data: mixed})|null $proposals
 * @property (EnlivyObject&object{data: mixed})|null $source_referrer_organization_user
 */
class Prospect extends ApiResource
{
    public const ?string OBJECT_NAME = 'prospect';
}
