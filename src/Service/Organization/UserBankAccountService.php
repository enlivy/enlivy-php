<?php

declare(strict_types=1);

namespace Enlivy\Service\Organization;

use Enlivy\Collection;
use Enlivy\EnlivyObject;
use Enlivy\Organization\UserBankAccount;
use Enlivy\Service\AbstractService;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Service\Concern\HasIncludes;
use Enlivy\Util\RequestOptions;

class UserBankAccountService extends AbstractService
{
    use HasIncludes;
    use HasFilters;

    protected const ?string RESOURCE_CLASS = UserBankAccount::class;

    public const array AVAILABLE_INCLUDES = [
        'organization_user',
    ];

    public const array AVAILABLE_FILTERS = [
        'type',
        'is_primary',
    ];

    /**
     * @param array{
     *     deleted?: -1|0|1,
     *     ids?: string|array<string>,
     *     type?: 'standard'|'paypal'|'stripe'|\Enlivy\Enums\BankAccount\Types,
     *     is_primary?: bool,
     *     limit?: int,
     *     page?: int,
     *     order_by?: string,
     *     order?: 'asc'|'desc',
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     * @return Collection<UserBankAccount>
     */
    public function list(string $userId, array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params);
        $this->validateFilters($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<UserBankAccount> */
        return $this->requestCollection('GET', $this->orgPath($orgId, "users/{$this->segment($userId)}/bank-accounts"), $params, $opts);
    }

    /**
     * @param array{
     *     type: 'standard'|'paypal'|'stripe'|\Enlivy\Enums\BankAccount\Types,
     *     information: array<string, mixed>,
     *     bank_name?: string|null,
     *     currency?: string|null,
     *     country_code?: string|null,
     *     address?: string|null,
     *     is_primary?: bool|null,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params What to send:
     * - `information`: `iban`, and `bic` if known, for a `standard` account; `routing_number` and `account_number` for
     *   one in the US; `email_address` for `paypal`; `account_id` for `stripe`
     */
    public function create(string $userId, array $params, ?RequestOptions $opts = null): UserBankAccount
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var UserBankAccount */
        return $this->request('POST', $this->orgPath($orgId, "users/{$this->segment($userId)}/bank-accounts"), $params, $opts);
    }

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function retrieve(string $userId, string $bankAccountId, array $params = [], ?RequestOptions $opts = null): UserBankAccount
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var UserBankAccount */
        return $this->request('GET', $this->orgPath($orgId, "users/{$this->segment($userId)}/bank-accounts/{$this->segment($bankAccountId)}"), $params, $opts);
    }

    /**
     * @param array{
     *     type?: 'standard'|'paypal'|'stripe'|\Enlivy\Enums\BankAccount\Types,
     *     bank_name?: string|null,
     *     currency?: string|null,
     *     country_code?: string|null,
     *     address?: string|null,
     *     information?: array<string, mixed>,
     *     is_primary?: bool|null,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     */
    public function update(string $userId, string $bankAccountId, array $params, ?RequestOptions $opts = null): UserBankAccount
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var UserBankAccount */
        return $this->request('PUT', $this->orgPath($orgId, "users/{$this->segment($userId)}/bank-accounts/{$this->segment($bankAccountId)}"), $params, $opts);
    }

    /** @param array{organization_id?: string|null} $params */
    public function delete(string $userId, string $bankAccountId, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('DELETE', $this->orgPath($orgId, "users/{$this->segment($userId)}/bank-accounts/{$this->segment($bankAccountId)}"), $params, $opts, EnlivyObject::class);
    }

    /** @param array{organization_id?: string|null} $params */
    public function restore(string $userId, string $bankAccountId, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('POST', $this->orgPath($orgId, "users/{$this->segment($userId)}/bank-accounts/restore/{$this->segment($bankAccountId)}"), $params, $opts, EnlivyObject::class);
    }

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function setPrimary(string $userId, string $bankAccountId, array $params = [], ?RequestOptions $opts = null): UserBankAccount
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var UserBankAccount */
        return $this->request('POST', $this->orgPath($orgId, "users/{$this->segment($userId)}/bank-accounts/{$this->segment($bankAccountId)}/set-primary"), $params, $opts);
    }
}
