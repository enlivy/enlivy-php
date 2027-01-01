<?php

declare(strict_types=1);

namespace Enlivy;

/**
 * @property string $id
 * @property string|null $user_account_type_id
 * @property string|null $name
 * @property string|null $first_name
 * @property string|null $last_name
 * @property string $username
 * @property string $email
 * @property string|null $email_verified_at
 * @property string|null $phone_number
 * @property string|null $phone_number_country_code
 * @property string|null $phone_verified_at
 * @property string|null $invitation_code
 * @property string|null $locale
 * @property string|null $country_code
 * @property string|null $timezone
 * @property string|null $phone_verification_sent_at
 * @property string|null $last_login_at
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property EnlivyObject|array|null $capabilities
 * @property (EnlivyObject&object{data: mixed})|null $organizations
 */
class User extends ApiResource
{
    public const ?string OBJECT_NAME = 'user';
}
