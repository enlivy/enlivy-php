<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;
use Enlivy\EnlivyObject;

/**
 * @property string|null $id
 * @property string|null $uploaded_by_user_id
 * @property string|null $organization_id
 * @property string|null $parent_organization_files_id
 * @property string|null $name
 * @property string|null $description
 * @property string $extension
 * @property int|null $size
 * @property string|null $context
 * @property bool|null $is_public
 * @property string|null $public_access_expires_at
 * @property string|null $file_url
 * @property string|null $deleted_at
 * @property string|null $deleted_by_user_id
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property string|null $url Of `create()`, where the file is sent
 * @property string|null $method Of `create()`, the HTTP method it is sent with
 * @property string|null $expires_at Of `create()`, until when it can be sent
 * @property string|null $file_name Of `create()`, the name the call that creates the record takes
 * @property (EnlivyObject&object{data: mixed})|null $deleted_by_user
 * @property (EnlivyObject&object{data: mixed})|null $organization
 * @property mixed $tag_ids
 * @property (EnlivyObject&object{data: mixed})|null $uploaded_by_user
 */
class File extends ApiResource
{
    public const ?string OBJECT_NAME = 'file';
}
