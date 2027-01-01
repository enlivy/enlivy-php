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
 * @phpstan-type ReturnFileFields array{
 *     return_key?: string|null,
 *     inputs?: array<string, mixed>|null,
 *     corrects_return_file_id?: string|null,
 *     content_hash?: string|null,
 *     organization_id?: string|null,
 * }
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
     * @param array{
     *     ids?: string|array<string>,
     *     status?: 'open'|'closed'|'filed'|'submitted'|\Enlivy\Enums\Tax\FilingPeriodStatuses,
     *     organization_tax_filing_jurisdiction_id?: string,
     *     organization_tax_type_id?: string,
     *     period_start_from?: string,
     *     period_start_to?: string,
     *     period_end_from?: string,
     *     period_end_to?: string,
     *     is_liability_cleared?: bool,
     *     limit?: int,
     *     page?: int,
     *     order_by?: string,
     *     order?: 'asc'|'desc',
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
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

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function retrieve(string $id, array $params = [], ?RequestOptions $opts = null): TaxFilingPeriod
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var TaxFilingPeriod */
        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts);
    }

    /**
     * @param array{
     *     organization_tax_filing_jurisdiction_id: string,
     *     organization_tax_type_id: string,
     *     period_start: string,
     *     period_end: string,
     *     tax_collectible?: int|float|string|null,
     *     tax_paid_input?: int|float|string|null,
     *     tax_withheld?: int|float|string|null,
     *     adjustments?: int|float|string|null,
     *     credit_applied_from_previous?: int|float|string|null,
     *     filing_due_date?: string|null,
     *     payment_due_date?: string|null,
     *     currency?: string|null,
     *     status?: 'open'|'closed'|\Enlivy\Enums\Accounting\PeriodStatuses,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params In some cases:
     * - `status` is open or closed: a filed period follows its filings
     */
    public function create(array $params, ?RequestOptions $opts = null): TaxFilingPeriod
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var TaxFilingPeriod */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /**
     * @param array{
     *     organization_tax_filing_jurisdiction_id?: string,
     *     organization_tax_type_id?: string,
     *     period_start?: string,
     *     period_end?: string,
     *     tax_collectible?: int|float|string|null,
     *     tax_paid_input?: int|float|string|null,
     *     tax_withheld?: int|float|string|null,
     *     adjustments?: int|float|string|null,
     *     credit_applied_from_previous?: int|float|string|null,
     *     filing_due_date?: string|null,
     *     payment_due_date?: string|null,
     *     currency?: string|null,
     *     status?: 'open'|'closed'|'filed'|'submitted'|\Enlivy\Enums\Tax\FilingPeriodStatuses,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params In some cases:
     * - `status` is open or closed: filed and submitted follow the filings of the period
     */
    public function update(string $id, array $params, ?RequestOptions $opts = null): TaxFilingPeriod
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var TaxFilingPeriod */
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
     * Adopt the server-computed figures as the declared figures. Only valid
     * while the period is open.
     *
     * @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params
     */
    public function acceptComputed(string $id, array $params = [], ?RequestOptions $opts = null): TaxFilingPeriod
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var TaxFilingPeriod */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/accept-computed"), $params, $opts);
    }

    /**
     * The mapped tax-return box figures for the period. Returns a raw box map,
     * not a filing-period resource. Pass `return_key` to select a specific
     * return when the jurisdiction has more than one.
     *
     * @param array{return_key?: string, organization_id?: string|null} $params
     */
    public function returnView(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);
        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/return"), $params, $opts, EnlivyObject::class);
    }

    /**
     * What the return file asks a person for, with the answers Enlivy already holds.
     *
     * @param array{return_key?: string, organization_id?: string|null} $params
     */
    public function returnFileInputs(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/return-file"), $params, $opts, EnlivyObject::class);
    }

    /**
     * The return its file would state: its lines, what refuses it, what the period misses, and the `content_hash`
     * `confirmReturnFile()` takes. Writes nothing.
     *
     * @param ReturnFileFields $params In some cases:
     * - `return_key` is the return of the filing period
     * - `inputs` is what the return of the filing period asks for
     */
    public function previewReturnFile(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/return-file/preview"), $params, $opts, EnlivyObject::class);
    }

    /**
     * Confirm what nobody stated in the return, as the preview lists it under `unstated`. A `409` without a code
     * means the records moved: preview again.
     *
     * @param array{
     *     content_hash: string,
     *     return_key?: string|null,
     *     inputs?: array<string, mixed>|null,
     *     corrects_return_file_id?: string|null,
     *     organization_id?: string|null,
     * } $params What to send:
     * - `content_hash`: the `unstated.content_hash` that `previewReturnFile()` answered: what it showed is what you
     *   confirm
     * In some cases:
     * - `return_key` is the return of the filing period
     * - `inputs` is what the return of the filing period asks for
     */
    public function confirmReturnFile(string $id, array $params, ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/return-file/confirmation"), $params, $opts, EnlivyObject::class);
    }

    /**
     * Write the file the tax authority takes and keep it in `taxReturnFiles`, for a person to validate, sign and
     * submit. `content` is base64; `return_file` is the file kept, null when none was.
     *
     * @param ReturnFileFields $params In some cases:
     * - `return_key` is the return of the filing period
     * - `inputs` is what the return of the filing period asks for
     */
    public function writeReturnFile(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/return-file"), $params, $opts, EnlivyObject::class);
    }

    /** @param array{locale?: 'da'|'de'|'en'|'fr'|'nl'|'ro', organization_id?: string|null} $params */
    public function salesJournal(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/sales-journal"), $params, $opts, EnlivyObject::class);
    }

    /** @param array{locale?: 'da'|'de'|'en'|'fr'|'nl'|'ro', organization_id?: string|null} $params */
    public function purchaseJournal(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/purchase-journal"), $params, $opts, EnlivyObject::class);
    }

    /**
     * The return beside what Enlivy works out for it today, the documents it lists and the other returns it must
     * agree with. Writes nothing.
     *
     * @param array{organization_id?: string|null} $params
     */
    public function reconciliations(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/reconciliations"), $params, $opts, EnlivyObject::class);
    }
}
