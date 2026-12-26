<?php

declare(strict_types=1);

namespace Enlivy\Service\Organization\Tax;

use Enlivy\Collection;
use Enlivy\EnlivyObject;
use Enlivy\Organization\TaxFilingPeriod;
use Enlivy\Service\AbstractService;
use Enlivy\Service\Concern\HasEventTrails;
use Enlivy\Service\Concern\HasRestore;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Service\Concern\HasIncludes;
use Enlivy\Util\RequestOptions;

/**
 * @method TaxFilingPeriod restore(string $id, array $params = [], ?RequestOptions $opts = null)
 */
class TaxFilingPeriodService extends AbstractService
{
    use HasEventTrails;
    use HasRestore;
    use HasIncludes;
    use HasFilters;

    protected const string RESOURCE = 'tax-filings/periods';
    protected const ?string RESOURCE_CLASS = TaxFilingPeriod::class;

    public const array AVAILABLE_INCLUDES = [
        'organization',
        'tax_filing_jurisdiction',
        'tax_type',
        'payments',
        'tax_registration',
    ];

    public const array AVAILABLE_FILTERS = [
        'status',
        'organization_tax_filing_jurisdiction_id',
        'organization_tax_type_id',
        'period_start_from',
        'period_start_to',
        'period_end_from',
        'period_end_to',
        'is_liability_cleared',
    ];

    /**
     * @return Collection<TaxFilingPeriod>
     */
    public function list(array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params);
        $this->validateFilters($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<TaxFilingPeriod> */
        return $this->requestCollection('GET', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    public function retrieve(string $id, array $params = [], ?RequestOptions $opts = null): TaxFilingPeriod
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var TaxFilingPeriod */
        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$id}"), $params, $opts);
    }

    public function create(array $params, ?RequestOptions $opts = null): TaxFilingPeriod
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var TaxFilingPeriod */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    public function update(string $id, array $params, ?RequestOptions $opts = null): TaxFilingPeriod
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var TaxFilingPeriod */
        return $this->request('PUT', $this->orgPath($orgId, self::RESOURCE . "/{$id}"), $params, $opts);
    }

    public function delete(string $id, array $params = [], ?RequestOptions $opts = null): TaxFilingPeriod
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var TaxFilingPeriod */
        return $this->request('DELETE', $this->orgPath($orgId, self::RESOURCE . "/{$id}"), $params, $opts);
    }

    /**
     * Adopt the server-computed figures as the declared figures. Only valid
     * while the period is open.
     */
    public function acceptComputed(string $id, array $params = [], ?RequestOptions $opts = null): TaxFilingPeriod
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var TaxFilingPeriod */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . "/{$id}/accept-computed"), $params, $opts);
    }

    /**
     * The mapped tax-return box figures for the period. Returns a raw box map,
     * not a filing-period resource. Pass `return_key` to select a specific
     * return when the jurisdiction has more than one.
     */
    public function returnView(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);
        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$id}/return"), $params, $opts, EnlivyObject::class);
    }

    /**
     * What the return file asks a person for, with the answers Enlivy already holds.
     */
    public function returnFileInputs(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$id}/return-file"), $params, $opts, EnlivyObject::class);
    }

    /**
     * The return its file would state: its lines, what refuses it, what the period misses, and the `content_hash`
     * `confirmReturnFile()` takes. Writes nothing.
     */
    public function previewReturnFile(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . "/{$id}/return-file/preview"), $params, $opts, EnlivyObject::class);
    }

    /**
     * Confirm what nobody stated in the return, as the preview lists it under `unstated`. A `409` without a code
     * means the records moved: preview again.
     */
    public function confirmReturnFile(string $id, array $params, ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . "/{$id}/return-file/confirmation"), $params, $opts, EnlivyObject::class);
    }

    /**
     * Write the file the tax authority takes and keep it in `taxReturnFiles`, for a person to validate, sign and
     * submit. `content` is base64; `return_file` is the file kept, null when none was.
     */
    public function writeReturnFile(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . "/{$id}/return-file"), $params, $opts, EnlivyObject::class);
    }

    public function salesJournal(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$id}/sales-journal"), $params, $opts, EnlivyObject::class);
    }

    public function purchaseJournal(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$id}/purchase-journal"), $params, $opts, EnlivyObject::class);
    }

    /**
     * The return beside what Enlivy works out for it today, the documents it lists and the other returns it must
     * agree with. Writes nothing.
     */
    public function reconciliations(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$id}/reconciliations"), $params, $opts, EnlivyObject::class);
    }
}
