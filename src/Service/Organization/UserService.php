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
 * @method User restore(string $id, array $params = [], ?RequestOptions $opts = null)
 */
class UserService extends AbstractService
{
    use HasRestore;
    use HasTagging;
    use HasEventTrails;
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
        'status',
        'created_at_from',
        'created_at_to',
        'updated_at_from',
        'updated_at_to',
    ];

    /**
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

    public function retrieve(string $id, array $params = [], ?RequestOptions $opts = null): User
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var User */
        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$id}"), $params, $opts);
    }

    public function create(array $params, ?RequestOptions $opts = null): User
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var User */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    public function update(string $id, array $params, ?RequestOptions $opts = null): User
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var User */
        return $this->request('PUT', $this->orgPath($orgId, self::RESOURCE . "/{$id}"), $params, $opts);
    }

    public function delete(string $id, array $params = [], ?RequestOptions $opts = null): User
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var User */
        return $this->request('DELETE', $this->orgPath($orgId, self::RESOURCE . "/{$id}"), $params, $opts);
    }

    /**
     * @return Collection<EnlivyObject>
     */
    public function activity(string $userId, array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params, []);
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->requestCollection('GET', $this->orgPath($orgId, self::RESOURCE . "/{$userId}/activity"), $params, $opts);
    }

    public function reportsOverview(string $userId, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$userId}/overview/reports"), $params, $opts);
    }

    /**
     * The counts and totals a person's record page shows. A section the caller may not open is left out, not zeroed.
     */
    public function summaryOverview(string $userId, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$userId}/overview/summary"), $params, $opts, EnlivyObject::class);
    }

    /**
     * What a person may do in the customer portal, flattened from every grant that reaches them.
     * `is_current` is false while a recent change is still being applied.
     */
    public function access(string $userId, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$userId}/access"), $params, $opts, EnlivyObject::class);
    }

    /**
     * Email a person the recap of a period, exactly as their Customer Portal shows it: last calendar
     * month unless `period_from` and `period_to` (Y-m-d, at most 92 days) are given, to their own
     * address unless `send_to` is.
     */
    public function recapEmail(string $userId, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . "/{$userId}/recap-email"), $params, $opts, EnlivyObject::class);
    }

    /**
     * Which emails about the organization's work the person receives: a boolean for each
     * `Enums\User\EmailNotifications` value. Answers the person themselves only.
     */
    public function emailNotifications(string $userId, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$userId}/email-notifications"), $params, $opts, EnlivyObject::class);
    }

    /**
     * Changes only the emails sent and answers all of them.
     */
    public function updateEmailNotifications(string $userId, array $params, ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('PUT', $this->orgPath($orgId, self::RESOURCE . "/{$userId}/email-notifications"), $params, $opts, EnlivyObject::class);
    }
}
