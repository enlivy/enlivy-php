<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;
use Enlivy\EnlivyObject;

/**
 * @property string $id
 * @property string $organization_id
 * @property string $country_code
 * @property string|null $subdivision_iso_3166
 * @property string $tax_family
 * @property string $scheme
 * @property string|null $registration_number
 * @property string|null $filing_frequency
 * @property string|null $cash_accounting_from
 * @property string|null $cash_accounting_to
 * @property string|null $exemption_vatex_code
 * @property EnlivyObject|array{}|null $exemption_reason_lang_map
 * @property string $effective_from
 * @property string|null $effective_to
 * @property string|null $validated_at
 * @property string|null $validation_source
 * @property string|null $validation_reference
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property string|null $deleted_at
 * @property string|null $deleted_by_user_id
 * @property (EnlivyObject&object{data: mixed})|null $organization
 */
class TaxRegistration extends ApiResource
{
    public const ?string OBJECT_NAME = 'tax_registration';
}
