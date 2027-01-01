<?php

declare(strict_types=1);

namespace Enlivy\Service\Organization;

use Enlivy\Collection;
use Enlivy\EnlivyObject;
use Enlivy\Organization\User;
use Enlivy\Service\AbstractService;
use Enlivy\Service\Concern\HasEventTrails;
use Enlivy\Service\Concern\HasImportColumnDetection;
use Enlivy\Service\Concern\HasImports;
use Enlivy\Service\Concern\HasResumableImports;
use Enlivy\Service\Concern\HasRestore;
use Enlivy\Service\Concern\HasTagging;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Service\Concern\HasIncludes;
use Enlivy\Util\RequestOptions;

/**
 * @phpstan-type ImportFields array{
 *     job_file: \CURLFile|\CURLStringFile,
 *     start_from_row: int,
 *     end_at_row?: int|null,
 *     dry_run?: bool|null,
 *     match_existing_by_email?: bool|null,
 *     date_format?: string|null,
 *     default_organization_user_role_id?: string|null,
 *     default_business_organization_user_role_id?: string|null,
 *     default_country_code?: string|null,
 *     default_locale?: string|null,
 *     default_organization_type?: string|null,
 *     determine_missing_iso_3166_with_ai?: bool|null,
 *     create_missing_tags?: bool|null,
 *     tags_separator?: string|null,
 *     field_position_organization_user_role?: int|null,
 *     field_position_country_code?: int|null,
 *     field_position_email?: int|null,
 *     field_position_first_name?: int|null,
 *     field_position_last_name?: int|null,
 *     field_position_name?: int|null,
 *     field_position_phone_number?: string|null,
 *     field_position_phone_number_country_code?: int|null,
 *     field_position_locale?: int|null,
 *     field_position_timezone?: int|null,
 *     field_position_birthdate?: int|null,
 *     field_position_organization_type?: int|null,
 *     field_position_address_line_1?: array<int>|null,
 *     field_position_address_line_2?: int|null,
 *     field_position_address_city?: int|null,
 *     field_position_address_county?: int|null,
 *     field_position_address_state?: int|null,
 *     field_position_address_zip_code?: int|null,
 *     field_position_address_iso_3166?: int|null,
 *     field_position_primary_tax_identifier?: int|null,
 *     field_position_tags?: int|null,
 *     field_position_identity_map?: array<string, int>|null,
 *     field_position_information_map?: array<string, int>|null,
 *     organization_id?: string|null,
 * }
 */
class UserService extends AbstractService
{
    use HasRestore;
    use HasTagging;
    use HasEventTrails;
    /**
     * @use HasImports<ImportFields> In some cases:
     * - `default_organization_user_role_id` is required without `field_position_organization_user_role`
     */
    use HasImports;
    use HasResumableImports;
    use HasImportColumnDetection;
    use HasIncludes;
    use HasFilters;

    protected const string RESOURCE = 'users';
    protected const ?string RESOURCE_CLASS = User::class;

    public const array AVAILABLE_INCLUDES = [
        'organization',
        'user_role',
        'parent_organization_user',
        'deleted_by_user',
        'tag_ids',
        'primary_bank_account',
        'bank_accounts',
        'identity_documents',
    ];

    public const array AVAILABLE_FILTERS = [
        'can_be_invoiced',
        'can_be_invoicing',
        'can_be_payrolled',
        'can_use_backoffice',
        'email',
        'kind',
        'organization_user_role_id',
        'parent_organization_user_id',
        'created_at_from',
        'created_at_to',
        'updated_at_from',
        'updated_at_to',
    ];

    public const array ACTIVITY_FILTERS = [
        'types',
        'created_at_from',
        'created_at_to',
        'updated_at_from',
        'updated_at_to',
    ];

    /**
     * @param array{
     *     deleted?: -1|0|1,
     *     ids?: string|array<string>,
     *     tag_ids?: string|array<string>,
     *     can_be_invoicing?: bool,
     *     can_be_invoiced?: bool,
     *     can_be_payrolled?: bool,
     *     can_use_backoffice?: bool,
     *     kind?: 'individual'|'organization'|'agent'|\Enlivy\Enums\User\Kinds,
     *     parent_organization_user_id?: string|null,
     *     email?: string,
     *     q?: string,
     *     created_at_from?: string,
     *     created_at_to?: string,
     *     updated_at_from?: string,
     *     updated_at_to?: string,
     *     organization_user_role_id?: string,
     *     limit?: int,
     *     page?: int,
     *     order_by?: string,
     *     order?: 'asc'|'desc',
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params In some cases:
     * - send both ends of a range, or neither: one alone is refused. They are `created_at_from` and `created_at_to`,
     *   `updated_at_from` and `updated_at_to`
     * @return Collection<User>
     */
    public function list(array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params);
        $this->validateFilters($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<User> */
        return $this->requestCollection('GET', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function retrieve(string $id, array $params = [], ?RequestOptions $opts = null): User
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var User */
        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts);
    }

    /**
     * @param array{
     *     organization_user_role_id: string,
     *     country_code: string,
     *     email?: string|null,
     *     phone_number?: string|null,
     *     phone_number_country_code?: string|null,
     *     address_city?: string|null,
     *     address_county?: string|null,
     *     address_state?: string|null,
     *     address_country_code?: string|null,
     *     address_iso_3166?: string|null,
     *     address_line_1?: string|null,
     *     address_line_2?: string|null,
     *     address_zip_code?: string|null,
     *     organization_type?: string|null,
     *     organization_information?: array<string, mixed>,
     *     locale?: string,
     *     timezone?: string|null,
     *     payment_stripe_customer_id?: string|null,
     *     payment_stripe_customer_ids?: array<string>|null,
     *     birthdate?: string|null,
     *     birthplace?: string|null,
     *     citizenship?: string|null,
     *     kind?: 'individual'|'organization'|'agent'|\Enlivy\Enums\User\Kinds|null,
     *     parent_organization_user_id?: string|null,
     *     first_name?: string,
     *     last_name?: string,
     *     name?: string,
     *     avatar?: \CURLFile|\CURLStringFile|null,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params In some cases:
     * - `payment_stripe_customer_id` is required with `payment_stripe_customer_ids`, and one of
     *   `payment_stripe_customer_ids`
     * - `payment_stripe_customer_ids` is required with `payment_stripe_customer_id`
     * - `parent_organization_user_id` is required when `kind` is `agent`
     * - `first_name` and `last_name` are required when `kind` is `individual` or `agent`, and required for a role of a
     *   person when no kind is sent
     * - `name` is required when `kind` is `organization`, and required for a business role when no kind is sent
     * - `address_iso_3166` is a subdivision of `address_country_code`, or of `country_code`
     */
    public function create(array $params, ?RequestOptions $opts = null): User
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var User */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /**
     * @param array{
     *     organization_user_role_id?: string,
     *     name?: string,
     *     first_name?: string,
     *     last_name?: string,
     *     email?: string|null,
     *     phone_number?: string|null,
     *     phone_number_country_code?: string|null,
     *     country_code?: string|null,
     *     address_city?: string|null,
     *     address_county?: string|null,
     *     address_state?: string|null,
     *     address_country_code?: string|null,
     *     address_iso_3166?: string|null,
     *     address_line_1?: string|null,
     *     address_line_2?: string|null,
     *     address_zip_code?: string|null,
     *     organization_type?: string|null,
     *     organization_information?: array<string, mixed>,
     *     locale?: string,
     *     timezone?: string|null,
     *     payment_stripe_customer_id?: string|null,
     *     payment_stripe_customer_ids?: array<string>|null,
     *     birthdate?: string|null,
     *     birthplace?: string|null,
     *     citizenship?: string|null,
     *     kind?: 'individual'|'organization'|\Enlivy\Enums\PartyTypes,
     *     parent_organization_user_id?: string|null,
     *     avatar?: \CURLFile|\CURLStringFile|null,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params In some cases:
     * - `name` is required when the kind becomes organization
     * - `first_name` and `last_name` are required when the kind becomes individual
     * - `address_iso_3166` is a subdivision of `address_country_code`, or of `country_code`
     * - `payment_stripe_customer_id` is one of `payment_stripe_customer_ids`
     */
    public function update(string $id, array $params, ?RequestOptions $opts = null): User
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var User */
        return $this->request('PUT', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts);
    }

    /** @param array{organization_id?: string|null} $params */
    public function delete(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        return $this->request('DELETE', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts, EnlivyObject::class);
    }

    /**
     * @param array{
     *     types?: array<string>,
     *     created_at_from?: string,
     *     created_at_to?: string,
     *     updated_at_from?: string,
     *     updated_at_to?: string,
     *     limit?: int,
     *     page?: int,
     *     organization_id?: string|null,
     * } $params In some cases:
     * - send both ends of a range, or neither: one alone is refused. They are `created_at_from` and `created_at_to`,
     *   `updated_at_from` and `updated_at_to`
     * @return Collection<EnlivyObject>
     */
    public function activity(string $userId, array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params, []);
        $this->validateFilters($params, self::ACTIVITY_FILTERS);
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->requestCollection('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($userId)}/activity"), $params, $opts, EnlivyObject::class);
    }

    /**
     * @param array{
     *     role?: 'author'|'recipient'|\Enlivy\Enums\Report\Roles,
     *     organization_report_schema_id?: array<string>,
     *     organization_project_id?: array<string>,
     *     report_date_from?: string,
     *     report_date_to?: string,
     *     created_at_from?: string,
     *     created_at_to?: string,
     *     updated_at_from?: string,
     *     updated_at_to?: string,
     *     organization_id?: string|null,
     * } $params In some cases:
     * - send both ends of a range, or neither: one alone is refused. They are `report_date_from` and `report_date_to`,
     *   `created_at_from` and `created_at_to`, `updated_at_from` and `updated_at_to`
     */
    public function reportsOverview(string $userId, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($userId)}/overview/reports"), $params, $opts, EnlivyObject::class);
    }

    /**
     * The counts and totals a person's record page shows. A section the caller may not open is left out, not zeroed.
     *
     * @param array{organization_id?: string|null} $params
     */
    public function summaryOverview(string $userId, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($userId)}/overview/summary"), $params, $opts, EnlivyObject::class);
    }

    /**
     * What a person may do in the customer portal, flattened from every grant that reaches them.
     * `is_current` is false while a recent change is still being applied.
     *
     * @param array{organization_id?: string|null} $params
     */
    public function access(string $userId, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($userId)}/access"), $params, $opts, EnlivyObject::class);
    }

    /**
     * Email a person the recap of a period, exactly as their Customer Portal shows it: last calendar
     * month unless `period_from` and `period_to` (Y-m-d, at most 92 days) are given, to their own
     * address unless `send_to` is.
     *
     * @param array{
     *     period_from?: string|null,
     *     period_to?: string|null,
     *     send_to?: string|null,
     *     cc?: array<string>|null,
     *     message?: string|null,
     *     locale?: string,
     *     organization_id?: string|null,
     * } $params In some cases:
     * - `period_from` is required with `period_to`
     * - `period_to` is required with `period_from`, and at most 92 days from `period_from`
     * - `send_to` is required when the person has no email address
     */
    public function recapEmail(string $userId, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($userId)}/recap-email"), $params, $opts, EnlivyObject::class);
    }

    /**
     * Which emails about the organization's work the person receives: a boolean for each
     * `Enums\User\EmailNotifications` value. Answers the person themselves only.
     *
     * @param array{organization_id?: string|null} $params
     */
    public function emailNotifications(string $userId, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($userId)}/email-notifications"), $params, $opts, EnlivyObject::class);
    }

    /**
     * Changes only the emails sent and answers all of them.
     *
     * @param array{
     *     weekly_recap?: bool,
     *     task_assigned?: bool,
     *     task_completed?: bool,
     *     tasks_due_digest?: bool,
     *     proposal_viewed?: bool,
     *     proposal_accepted?: bool,
     *     proposal_rejected?: bool,
     *     proposal_expired?: bool,
     *     proposal_contract_generated?: bool,
     *     organization_id?: string|null,
     * } $params
     */
    public function updateEmailNotifications(string $userId, array $params, ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('PUT', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($userId)}/email-notifications"), $params, $opts, EnlivyObject::class);
    }
}
