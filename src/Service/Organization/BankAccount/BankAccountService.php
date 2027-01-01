<?php

declare(strict_types=1);

namespace Enlivy\Service\Organization\BankAccount;

use Enlivy\Collection;
use Enlivy\DownloadedFile;
use Enlivy\EnlivyObject;
use Enlivy\Organization\BankAccount;
use Enlivy\Service\AbstractService;
use Enlivy\Service\Concern\HasRestore;
use Enlivy\Service\Concern\HasTagging;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Service\Concern\HasIncludes;
use Enlivy\Util\RequestOptions;

class BankAccountService extends AbstractService
{
    use HasRestore;
    use HasTagging;
    use HasIncludes;
    use HasFilters;

    protected const string RESOURCE = 'bank-accounts';
    protected const ?string RESOURCE_CLASS = BankAccount::class;

    public const array AVAILABLE_INCLUDES = [
        'organization',
        'bank_account_data_account_detail',
        'bank_account_data_bridge',
        'deleted_by_user',
        'tag_ids',
    ];

    public const array AVAILABLE_FILTERS = [];

    /**
     * @param array{
     *     deleted?: -1|0|1,
     *     ids?: string|array<string>,
     *     tag_ids?: string|array<string>,
     *     q_in?: string|array<string>,
     *     q?: string,
     *     limit?: int,
     *     page?: int,
     *     order_by?: string,
     *     order?: 'asc'|'desc',
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     * @return Collection<BankAccount>
     */
    public function list(array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params);
        $this->validateFilters($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<BankAccount> */
        return $this->requestCollection('GET', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function retrieve(string $id, array $params = [], ?RequestOptions $opts = null): BankAccount
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var BankAccount */
        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts);
    }

    /**
     * @param array{
     *     name: string,
     *     currency: string,
     *     bank_name?: string|null,
     *     bank_address?: string|null,
     *     bank_country_code?: string,
     *     account_information?: array<string, mixed>,
     *     balance?: int|float|string,
     *     type?: 'standard'|'paypal'|'stripe'|'cash'|\Enlivy\Enums\BankAccount\Types,
     *     holder_organization_user_id?: string|null,
     *     payment_qr_types?: array<'iso_20022'|'ropay'|'sepa'|\Enlivy\Enums\BankAccount\PaymentQRTypes>|null,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params In some cases:
     * - `bank_name`, `bank_address` and `bank_country_code` are required unless `type` is `cash`
     * - `account_information` is required unless `type` is `cash`, and refused when `type` is `cash`, and the keys of
     *   the account type
     */
    public function create(array $params, ?RequestOptions $opts = null): BankAccount
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var BankAccount */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /**
     * @param array{
     *     name?: string,
     *     balance?: int|float|string,
     *     currency?: string,
     *     bank_name?: string|null,
     *     bank_address?: string|null,
     *     bank_country_code?: string,
     *     type?: 'standard'|'paypal'|'stripe'|'cash'|\Enlivy\Enums\BankAccount\Types,
     *     holder_organization_user_id?: string|null,
     *     account_information?: array<string, mixed>,
     *     payment_qr_types?: array<'iso_20022'|'ropay'|'sepa'|\Enlivy\Enums\BankAccount\PaymentQRTypes>|null,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params In some cases:
     * - `type` is refused when it changes to or from cash
     * - `account_information` is refused when `type` is `cash`, and the keys of the account type
     */
    public function update(string $id, array $params, ?RequestOptions $opts = null): BankAccount
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var BankAccount */
        return $this->request('PUT', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts);
    }

    /** @param array{organization_id?: string|null} $params */
    public function delete(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        return $this->request('DELETE', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts, EnlivyObject::class);
    }

    /** @param array{convert_to_currency?: string, organization_id?: string|null} $params */
    public function balance(array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $this->validateIncludes($params, []);
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . '/balance'), $params, $opts, EnlivyObject::class);
    }

    /**
     * Download every statement the organization holds for one month, across all bank accounts.
     *
     * Takes `year` and `month`; returns the archive bytes.
     *
     * @param array{
     *     year: int,
     *     month: int,
     *     organization_id?: string|null,
     * } $params
     */
    public function downloadStatementsForMonth(array $params, ?RequestOptions $opts = null): DownloadedFile
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->requestRaw('GET', $this->orgPath($orgId, 'bank-accounts/download-statements'), $params, $opts);
    }
}
