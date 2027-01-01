<?php

declare(strict_types=1);

namespace Enlivy\Service\Organization\BankAccount;

use Enlivy\Collection;
use Enlivy\DownloadedFile;
use Enlivy\EnlivyObject;
use Enlivy\Organization\BankAccountStatement;
use Enlivy\Service\AbstractService;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Service\Concern\HasIncludes;
use Enlivy\Util\RequestOptions;

/**
 * The statement archive kept under a bank account: one dated document per period.
 */
class BankAccountStatementService extends AbstractService
{
    use HasIncludes;
    use HasFilters;

    protected const ?string RESOURCE_CLASS = BankAccountStatement::class;

    public const array AVAILABLE_INCLUDES = [
        'organization',
        'bank_account',
        'uploaded_by_user',
        'deleted_by_user',
    ];

    public const array AVAILABLE_FILTERS = [];

    /**
     * @param array{
     *     deleted?: -1|0|1,
     *     ids?: string|array<string>,
     *     q_in?: array<string>,
     *     q?: string,
     *     limit?: int,
     *     page?: int,
     *     order_by?: string,
     *     order?: 'asc'|'desc',
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     * @return Collection<BankAccountStatement>
     */
    public function list(string $bankAccountId, array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params);
        $this->validateFilters($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<BankAccountStatement> */
        return $this->requestCollection('GET', $this->orgPath($orgId, "bank-accounts/{$this->segment($bankAccountId)}/statements"), $params, $opts);
    }

    /**
     * Upload a statement. Multipart: `file`, plus `period_start`, `period_end` and `format`.
     *
     * @param array{
     *     period_start: string,
     *     period_end: string,
     *     format: 'pdf'|'mt940'|'camt_053'|'csv'|'spreadsheet'|'other'|\Enlivy\Enums\BankAccount\StatementFormats,
     *     source_file_name?: string,
     *     file_name?: string|null,
     *     reference?: string|null,
     *     file?: \CURLFile|\CURLStringFile,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params In some cases:
     * - `file` is required without `source_file_name`
     * - `source_file_name` and `file_name` are refused with `file`
     */
    public function create(string $bankAccountId, array $params, ?RequestOptions $opts = null): BankAccountStatement
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var BankAccountStatement */
        return $this->request('POST', $this->orgPath($orgId, "bank-accounts/{$this->segment($bankAccountId)}/statements"), $params, $opts);
    }

    /** @param array{organization_id?: string|null} $params */
    public function download(string $bankAccountId, string $statementId, array $params = [], ?RequestOptions $opts = null): DownloadedFile
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->requestRaw('GET', $this->orgPath($orgId, "bank-accounts/{$this->segment($bankAccountId)}/statements/{$this->segment($statementId)}/download"), $params, $opts);
    }

    /** @param array{organization_id?: string|null} $params */
    public function delete(string $bankAccountId, string $statementId, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('DELETE', $this->orgPath($orgId, "bank-accounts/{$this->segment($bankAccountId)}/statements/{$this->segment($statementId)}"), $params, $opts, EnlivyObject::class);
    }

    /** @param array{organization_id?: string|null} $params */
    public function restore(string $bankAccountId, string $statementId, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('POST', $this->orgPath($orgId, "bank-accounts/{$this->segment($bankAccountId)}/statements/restore/{$this->segment($statementId)}"), $params, $opts, EnlivyObject::class);
    }
}
