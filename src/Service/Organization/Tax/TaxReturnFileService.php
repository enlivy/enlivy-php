<?php

declare(strict_types=1);

namespace Enlivy\Service\Organization\Tax;

use Enlivy\Collection;
use Enlivy\DownloadedFile;
use Enlivy\EnlivyObject;
use Enlivy\Organization\TaxReturnCorrection;
use Enlivy\Organization\TaxReturnFile;
use Enlivy\Organization\TaxReturnFileFiling;
use Enlivy\Service\AbstractService;
use Enlivy\Service\Concern\HasDownload;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Service\Concern\HasIncludes;
use Enlivy\Service\Concern\HasRestore;
use Enlivy\Util\RequestOptions;

/**
 * The files of tax returns, written by Enlivy or made elsewhere and uploaded. Enlivy never submits one.
 */
class TaxReturnFileService extends AbstractService
{
    /** @use HasDownload<array{organization_id?: string|null}> */
    use HasDownload;
    use HasRestore;
    use HasIncludes;
    use HasFilters;

    protected const string RESOURCE = 'tax-filings/return-files';
    protected const ?string RESOURCE_CLASS = TaxReturnFile::class;

    public const array AVAILABLE_INCLUDES = [
        'organization',
        'tax_filing_period',
        'corrects',
        'filings',
        'created_by_user',
    ];

    public const array FILING_INCLUDES = [
        'organization',
        'tax_return_file',
        'recorded_by_user',
    ];

    public const array AVAILABLE_FILTERS = [
        'organization_tax_filing_period_id',
        'return_key',
        'country_code',
        'source',
    ];

    /**
     * @param array{
     *     deleted?: -1|0|1,
     *     ids?: string|array<string>,
     *     organization_tax_filing_period_id?: string,
     *     return_key?: string,
     *     country_code?: string,
     *     source?: 'written'|'uploaded'|\Enlivy\Enums\Tax\ReturnFileSources,
     *     limit?: int,
     *     page?: int,
     *     order_by?: string,
     *     order?: 'asc'|'desc',
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     * @return Collection<TaxReturnFile>
     */
    public function list(array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params);
        $this->validateFilters($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<TaxReturnFile> */
        return $this->requestCollection('GET', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function retrieve(string $id, array $params = [], ?RequestOptions $opts = null): TaxReturnFile
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var TaxReturnFile */
        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts);
    }

    /**
     * Upload a `file` made elsewhere. An XML states its return, country and days itself; for a PDF send them.
     *
     * @param array{
     *     file: \CURLFile|\CURLStringFile,
     *     return_key?: string|null,
     *     organization_tax_filing_period_id?: string|null,
     *     country_code?: string|null,
     *     period_start?: string|null,
     *     period_end?: string|null,
     *     corrects_return_file_id?: string|null,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params In some cases:
     * - `organization_tax_filing_period_id` is refused with `country_code`, `period_start` or `period_end`
     */
    public function create(array $params, ?RequestOptions $opts = null): TaxReturnFile
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var TaxReturnFile */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /** @param array{organization_id?: string|null} $params */
    public function delete(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('DELETE', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts, EnlivyObject::class);
    }

    /**
     * The PDF the tax authority's own program made from the file, to sign and file.
     *
     * @param array{organization_id?: string|null} $params
     */
    public function downloadHandover(string $id, array $params = [], ?RequestOptions $opts = null): DownloadedFile
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->requestRaw('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/handover"), $params, $opts);
    }

    /**
     * What changed in the records since the file was written, line by line.
     *
     * @param array{organization_id?: string|null} $params
     */
    public function changes(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/changes"), $params, $opts, EnlivyObject::class);
    }

    /**
     * Propose a correction for each changed line not answered yet. Answers every correction of the file, decided ones
     * included: read `status`.
     *
     * @param array{organization_id?: string|null} $params
     * @return Collection<TaxReturnCorrection>
     */
    public function proposeChanges(string $id, array $params = [], ?RequestOptions $opts = null): Collection
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<TaxReturnCorrection> */
        return $this->requestCollection('POST', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/changes/propose"), $params, $opts, TaxReturnCorrection::class);
    }

    /**
     * @param array{
     *     limit?: int,
     *     page?: int,
     *     order_by?: string,
     *     order?: 'asc'|'desc',
     *     include?: string|array<value-of<self::FILING_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     * @return Collection<TaxReturnFileFiling>
     */
    public function filings(string $id, array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params, self::FILING_INCLUDES);
        $this->validateFilters($params, []);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<TaxReturnFileFiling> */
        return $this->requestCollection('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/filings"), $params, $opts, TaxReturnFileFiling::class);
    }

    /**
     * Record that the file was filed, or what the authority answered.
     *
     * @param array{
     *     status: 'filed'|'accepted'|'rejected'|'retraction'|\Enlivy\Enums\Tax\ReturnFileFilingStatuses,
     *     retracts_filing_id?: string|null,
     *     filed_on?: string|null,
     *     authority_reference?: string|null,
     *     file?: \CURLFile|\CURLStringFile|null,
     *     include?: string|array<value-of<self::FILING_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params In some cases:
     * - `retracts_filing_id` is required when `status` is `retraction`, and refused otherwise
     * - `filed_on` is required when `status` is `filed`, and refused when `status` is `retraction`
     * - `authority_reference` and `file` are refused when `status` is `retraction`
     */
    public function createFiling(string $id, array $params, ?RequestOptions $opts = null): TaxReturnFileFiling
    {
        $this->validateIncludes($params, self::FILING_INCLUDES);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var TaxReturnFileFiling */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/filings"), $params, $opts, TaxReturnFileFiling::class);
    }

    /** @param array{organization_id?: string|null} $params */
    public function downloadFilingReceipt(string $id, string $filingId, array $params = [], ?RequestOptions $opts = null): DownloadedFile
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->requestRaw('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/filings/{$this->segment($filingId)}/receipt"), $params, $opts);
    }
}
