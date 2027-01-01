<?php

declare(strict_types=1);

namespace Enlivy;

/**
 * @property string $id
 * @property string|null $user_id
 * @property string|null $organization_id
 * @property string $environment
 * @property string $name
 * @property string|null $slug
 * @property string|null $type
 * @property string|null $country_code
 * @property string|null $timezone
 * @property string|null $address_line_1
 * @property string|null $address_line_2
 * @property string|null $address_city
 * @property string|null $address_county
 * @property string|null $address_state
 * @property string|null $address_iso_3166
 * @property string|null $address_zip_code
 * @property string $locale
 * @property array $locale_list
 * @property string|null $currency
 * @property array $currency_list
 * @property EnlivyObject|array $information
 * @property array|null $feature_list
 * @property string|null $accounting_email_address
 * @property string|null $accounting_contact_phone
 * @property string|null $accounting_contact_phone_country_code
 * @property EnlivyObject|array{} $branding_map
 * @property string|null $branding_icon_organization_file_id
 * @property string|null $branding_logo_organization_file_id
 * @property string|null $user_portal_domain
 * @property string|null $user_portal_domain_status
 * @property string $customer_portal_base_url
 * @property EnlivyObject|array{} $integrations
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property string|null $deleted_at
 * @property (EnlivyObject&object{data: mixed})|null $branding_icon
 * @property (EnlivyObject&object{data: mixed})|null $branding_logo
 * @property (EnlivyObject&object{data: mixed})|null $deleted_by_user
 * @property mixed $email_sending
 * @property mixed $own_organization_user_id
 * @property mixed $schema
 * @property mixed $settings
 * @property mixed $sms_sending
 * @property (EnlivyObject&object{data: mixed})|null $tenant_billing
 * @property mixed $user_abilities
 */
class Organization extends ApiResource
{
    public const ?string OBJECT_NAME = 'organization';
}
