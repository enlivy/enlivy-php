<?php

declare(strict_types=1);

namespace Enlivy;

/**
 * @property string $id
 * @property string|null $user_account_type_id
 * @property string $code
 * @property string|null $user_id
 * @property int $remaining_redeems
 * @property int $redeem_count
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property string|null $deleted_at
 * @property (EnlivyObject&object{data: mixed})|null $deleted_by_user
 */
class InvitationCode extends ApiResource
{
    public const ?string OBJECT_NAME = 'invitation_code';
}
