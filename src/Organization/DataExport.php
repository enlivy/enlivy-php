<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;
use Enlivy\EnlivyObject;

/**
 * @property string $id
 * @property string $status
 * @property string $type
 * @property EnlivyObject|array|null $parameters
 * @property EnlivyObject|array{}|null $progress
 * @property EnlivyObject|array|null $data_schema
 * @property string|null $current_export_table
 * @property string|null $current_export_table_last_error
 * @property string|null $current_export_last_created_at
 * @property array|null $export_remaining_items
 * @property string|null $job_pickup_at
 * @property string|null $job_started_at
 * @property string|null $completed_at
 * @property string|null $available_until
 * @property string|null $created_at
 * @property string|null $updated_at
 */
class DataExport extends ApiResource
{
    public const ?string OBJECT_NAME = 'data_export';
}
