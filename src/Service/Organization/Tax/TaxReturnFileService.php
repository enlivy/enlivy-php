<?php

declare(strict_types=1);

namespace Enlivy\Service\Organization\Tax;

use Enlivy\Collection;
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

    public function retrieve(string $id, array $params = [], ?RequestOptions $opts = null): TaxReturnFile
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var TaxReturnFile */
        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$id}"), $params, $opts);
    }

    /**
     * Upload a `file` made elsewhere. An XML states its return, country and days itself; for a PDF send them.
     */
    public function create(array $params, ?RequestOptions $opts = null): TaxReturnFile
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var TaxReturnFile */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    public function delete(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('DELETE', $this->orgPath($orgId, self::RESOURCE . "/{$id}"), $params, $opts, EnlivyObject::class);
    }

    /**
     * The PDF the tax authority's own program made from the file, to sign and file.
     */
    public function downloadHandover(string $id, array $params = [], ?RequestOptions $opts = null): string
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->requestRaw('GET', $this->orgPath($orgId, self::RESOURCE . "/{$id}/handover"), $params, $opts);
    }

    /**
     * What changed in the records since the file was written, line by line.
     */
    public function changes(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$id}/changes"), $params, $opts, EnlivyObject::class);
    }

    /**
     * Propose a correction for each changed line not answered yet. Answers every correction of the file, decided ones
     * included: read `status`.
     *
     * @return Collection<TaxReturnCorrection>
     */
    public function proposeChanges(string $id, array $params = [], ?RequestOptions $opts = null): Collection
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<TaxReturnCorrection> */
        return $this->requestCollection('POST', $this->orgPath($orgId, self::RESOURCE . "/{$id}/changes/propose"), $params, $opts, TaxReturnCorrection::class);
    }

    /**
     * @return Collection<TaxReturnFileFiling>
     */
    public function filings(string $id, array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params, self::FILING_INCLUDES);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<TaxReturnFileFiling> */
        return $this->requestCollection('GET', $this->orgPath($orgId, self::RESOURCE . "/{$id}/filings"), $params, $opts, TaxReturnFileFiling::class);
    }

    /**
     * Record that the file was filed, or what the authority answered.
     */
    public function createFiling(string $id, array $params, ?RequestOptions $opts = null): TaxReturnFileFiling
    {
        $this->validateIncludes($params, self::FILING_INCLUDES);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var TaxReturnFileFiling */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . "/{$id}/filings"), $params, $opts, TaxReturnFileFiling::class);
    }

    public function downloadFilingReceipt(string $id, string $filingId, array $params = [], ?RequestOptions $opts = null): string
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->requestRaw('GET', $this->orgPath($orgId, self::RESOURCE . "/{$id}/filings/{$filingId}/receipt"), $params, $opts);
    }
}
