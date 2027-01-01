<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;
use Enlivy\EnlivyObject;

/**
 * @property string $id
 * @property string $organization_id
 * @property string $organization_user_role_id
 * @property string $kind What the contact is: a value of `Enlivy\Enums\User\Kinds`
 * @property string|null $parent_organization_user_id The contact this one sits under
 * @property string|null $user_id
 * @property string $name
 * @property string $first_name
 * @property string $last_name
 * @property string|null $email
 * @property string|null $phone_number
 * @property string|null $phone_number_country_code
 * @property string|null $country_code
 * @property string|null $address_line_1
 * @property string|null $address_line_2
 * @property string|null $address_city
 * @property string|null $address_county
 * @property string|null $address_state
 * @property string|null $address_iso_3166
 * @property string|null $address_country_code
 * @property string|null $address_zip_code
 * @property string $locale
 * @property string|null $timezone
 * @property string|null $payment_stripe_customer_id
 * @property array|null $payment_stripe_customer_ids
 * @property string|null $organization_type
 * @property EnlivyObject|array|null $organization_information
 * @property bool|null $organization_is_eu_vat_registered
 * @property string|null $birthdate
 * @property string|null $birthplace
 * @property string|null $citizenship
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property string|null $deleted_at
 * @property bool $is_business_entity Whether `kind` is `organization`. Read only.
 * @property string|null $last_used_at
 * @property string|null $avatar_url URL to user's avatar image (uploaded 512x512 JPEG, or Gravatar fallback from email, or null)
 * @property (EnlivyObject&object{data: mixed})|null $bank_accounts
 * @property (EnlivyObject&object{data: mixed})|null $deleted_by_user
 * @property (EnlivyObject&object{data: mixed})|null $identity_documents
 * @property (EnlivyObject&object{data: mixed})|null $organization
 * @property (EnlivyObject&object{data: mixed})|null $parent_organization_user
 * @property (EnlivyObject&object{data: mixed})|null $primary_bank_account
 * @property mixed $tag_ids
 * @property (EnlivyObject&object{data: mixed})|null $user_role
 */
class User extends ApiResource
{
    public const ?string OBJECT_NAME = 'organization_user';
}
