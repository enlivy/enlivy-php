<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;
use Enlivy\EnlivyObject;

/**
 * @property string $id
 * @property string $organization_id
 * @property string|null $organization_user_id
 * @property string|null $organization_contract_id
 * @property string|null $type
 * @property string $jurisdiction_code
 * @property string|null $jurisdiction_subdivision_iso_3166
 * @property string $timezone
 * @property string|null $workweek_start
 * @property string|null $contract_number
 * @property string|null $contract_date
 * @property string|null $occupation_code
 * @property string $job_title
 * @property string|null $work_site
 * @property string|null $start_date
 * @property string|null $start_date_source
 * @property string|null $end_date
 * @property string|null $end_date_source
 * @property string|null $end_reason
 * @property string $lifecycle
 * @property string $registry_status
 * @property string|null $registry_reference
 * @property string|null $registry_last_verified_at
 * @property string|null $pay_period
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property string|null $deleted_at
 * @property (EnlivyObject&object{data: mixed})|null $deleted_by_user
 * @property (EnlivyObject&object{data: mixed})|null $organization
 * @property (EnlivyObject&object{data: mixed})|null $organization_contract
 * @property (EnlivyObject&object{data: mixed})|null $organization_employment_agreements
 * @property (EnlivyObject&object{data: mixed})|null $organization_employment_jurisdictions
 * @property (EnlivyObject&object{data: mixed})|null $organization_user
 */
class Employment extends ApiResource
{
    public const ?string OBJECT_NAME = 'employment';
}
