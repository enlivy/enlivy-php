<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;
use Enlivy\EnlivyObject;

/**
 * @property string $id
 * @property string $organization_id
 * @property string|null $organization_contract_id
 * @property string|null $organization_contract_prefix_id
 * @property string $organization_sender_user_id
 * @property string $organization_receiver_user_id
 * @property string|null $organization_file_id
 * @property string $organization_contract_status_id
 * @property string|null $layout
 * @property string|null $category
 * @property string $locale
 * @property string $number
 * @property string|null $source
 * @property string $title
 * @property string|null $sub_title
 * @property string|null $content_introduction
 * @property string|null $content_signature_disclaimer
 * @property string $direction
 * @property string|null $signed_by_all_parties_at
 * @property string|null $content_locked_at
 * @property string $issued_at
 * @property string|null $ends_at
 * @property string|null $renewed_at
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property string|null $deleted_at
 * @property string|null $deleted_by_user_id
 * @property mixed $abilities
 * @property (EnlivyObject&object{data: mixed})|null $contract_chapters
 * @property (EnlivyObject&object{data: mixed})|null $contract_parties
 * @property (EnlivyObject&object{data: mixed})|null $contract_prefix
 * @property (EnlivyObject&object{data: mixed})|null $contract_status
 * @property (EnlivyObject&object{data: mixed})|null $deleted_by_user
 * @property (EnlivyObject&object{data: mixed})|null $file
 * @property (EnlivyObject&object{data: mixed})|null $organization
 * @property (EnlivyObject&object{data: mixed})|null $parent_contract
 * @property (EnlivyObject&object{data: mixed})|null $receiver_user
 * @property (EnlivyObject&object{data: mixed})|null $sender_user
 */
class Contract extends ApiResource
{
    public const ?string OBJECT_NAME = 'contract';
}
