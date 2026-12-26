<?php

declare(strict_types=1);

namespace Enlivy\Service\Organization\Accounting;

use Enlivy\Collection;
use Enlivy\Organization\AccountingBookFile;
use Enlivy\Service\AbstractService;
use Enlivy\Service\Concern\HasDownload;
use Enlivy\Service\Concern\HasEventTrails;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Service\Concern\HasIncludes;
use Enlivy\Service\Concern\HasRestore;
use Enlivy\Util\RequestOptions;

/**
 * Documents of the books as files: temporary ones until they expire, and the books an organization keeps.
 *
 * @method AccountingBookFile restore(string $id, array $params = [], ?RequestOptions $opts = null)
 */
class AccountingBookFileService extends AbstractService
{
    use HasEventTrails;
    use HasDownload;
    use HasRestore;
    use HasIncludes;
    use HasFilters;

    protected const string RESOURCE = 'accounting/book-files';
    protected const ?string RESOURCE_CLASS = AccountingBookFile::class;

    public const array AVAILABLE_INCLUDES = [
        'organization',
        'organization_accounting_fiscal_year',
        'created_by_user',
        'deleted_by_user',
    ];

    public const array AVAILABLE_FILTERS = [
        'book_document_kind',
        'format',
        'status',
        'retention',
        'origin',
        'is_standing',
    ];

    /**
     * @return Collection<AccountingBookFile>
     */
    public function list(array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params);
        $this->validateFilters($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<AccountingBookFile> */
        return $this->requestCollection('GET', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    public function retrieve(string $id, array $params = [], ?RequestOptions $opts = null): AccountingBookFile
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var AccountingBookFile */
        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$id}"), $params, $opts);
    }

    /**
     * The file is made in the background: read it again until its status says it is ready, then `download()`.
     * A document whose kept book stands answers that book.
     */
    public function create(array $params, ?RequestOptions $opts = null): AccountingBookFile
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var AccountingBookFile */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /**
     * Keep the signed copy of a document. The file is sent to a link of `misc->createUploadLink()` first and named
     * by `source_file_name`.
     */
    public function createSignedCopy(array $params, ?RequestOptions $opts = null): AccountingBookFile
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var AccountingBookFile */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . '/signed-copies'), $params, $opts);
    }

    /**
     * Takes `deletion_reason` and `deletion_note`.
     */
    public function delete(string $id, array $params = [], ?RequestOptions $opts = null): AccountingBookFile
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var AccountingBookFile */
        return $this->request('DELETE', $this->orgPath($orgId, self::RESOURCE . "/{$id}"), $params, $opts);
    }
}
