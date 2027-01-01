<?php

declare(strict_types=1);

namespace Enlivy\Service\Organization\Contract;

use Enlivy\Collection;
use Enlivy\DownloadedFile;
use Enlivy\EnlivyObject;
use Enlivy\Organization\Contract;
use Enlivy\Organization\Connection;
use Enlivy\Service\AbstractService;
use Enlivy\Service\Concern\HasDownload;
use Enlivy\Service\Concern\HasRestore;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Service\Concern\HasIncludes;
use Enlivy\Util\RequestOptions;

/**
 * @phpstan-type IdentityDocumentFields array{
 *     id?: string|null,
 *     kind?: 'national_identifier'|'identity_card'|'passport'|\Enlivy\Enums\User\IdentityDocumentKinds|null,
 *     country_code?: string|null,
 *     information?: array<string, mixed>|null,
 *     issued_on?: string|null,
 *     expiration_date?: string|null,
 * }
 */
class ContractService extends AbstractService
{
    use HasRestore;
    /** @use HasDownload<array{organization_id?: string|null}> */
    use HasDownload;
    use HasIncludes;
    use HasFilters;

    protected const string RESOURCE = 'contracts';
    protected const ?string RESOURCE_CLASS = Contract::class;

    public const array AVAILABLE_INCLUDES = [
        'organization',
        'parent_contract',
        'sender_user',
        'receiver_user',
        'file',
        'contract_status',
        'deleted_by_user',
        'contract_chapters',
        'contract_parties',
        'contract_prefix',
    ];

    public const array AVAILABLE_FILTERS = [
        'organization_contract_status_id',
        'organization_receiver_user_id',
        'organization_sender_user_id',
        'organization_user_id',
        'parent_organization_contract_id',
        'awaiting_signature',
        'awaiting_my_signature',
        'awaiting_others_signature',
        'category',
        'locale',
        'source',
        'direction',
        'issued_at_from',
        'issued_at_to',
        'ends_at_from',
        'ends_at_to',
        'created_at_from',
        'created_at_to',
        'updated_at_from',
        'updated_at_to',
    ];

    public const array CONNECTION_FILTERS = [
        'liveness',
        'entity',
    ];

    /**
     * @param array{
     *     deleted?: -1|0|1,
     *     ids?: string|array<string>,
     *     locale?: string,
     *     direction?: 'inbound'|'outbound'|\Enlivy\Enums\Receipt\Directions,
     *     organization_sender_user_id?: string,
     *     organization_receiver_user_id?: string,
     *     organization_user_id?: string,
     *     category?: 'core'|'amendment'|'addenda'|'supplement'|\Enlivy\Enums\Contract\Categories,
     *     source?: 'uploaded'|'internal'|\Enlivy\Enums\Contract\Sources,
     *     organization_contract_status_id?: string,
     *     parent_organization_contract_id?: string,
     *     awaiting_signature?: bool,
     *     awaiting_my_signature?: bool,
     *     awaiting_others_signature?: bool,
     *     issued_at_from?: string,
     *     issued_at_to?: string,
     *     ends_at_from?: string,
     *     ends_at_to?: string,
     *     created_at_from?: string,
     *     created_at_to?: string,
     *     updated_at_from?: string,
     *     updated_at_to?: string,
     *     q?: string,
     *     limit?: int,
     *     page?: int,
     *     order_by?: string,
     *     order?: 'asc'|'desc',
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params In some cases:
     * - send both ends of a range, or neither: one alone is refused. They are `issued_at_from` and `issued_at_to`,
     *   `ends_at_from` and `ends_at_to`, `created_at_from` and `created_at_to`, `updated_at_from` and `updated_at_to`
     * @return Collection<Contract>
     */
    public function list(array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params);
        $this->validateFilters($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<Contract> */
        return $this->requestCollection('GET', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function retrieve(string $id, array $params = [], ?RequestOptions $opts = null): Contract
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var Contract */
        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts);
    }

    /**
     * @param array{
     *     organization_sender_user_id: string,
     *     organization_receiver_user_id: string,
     *     organization_contract_status_id: string,
     *     category: 'core'|'amendment'|'addenda'|'supplement'|\Enlivy\Enums\Contract\Categories,
     *     title: string,
     *     direction: 'inbound'|'outbound'|\Enlivy\Enums\Receipt\Directions,
     *     issued_at: string,
     *     organization_contract_id?: string|null,
     *     number?: string,
     *     source_file_name?: string,
     *     organization_file_id?: string|null,
     *     layout?: 'template_1'|null,
     *     locale?: string,
     *     source?: 'uploaded'|'internal'|\Enlivy\Enums\Contract\Sources,
     *     sub_title?: string|null,
     *     ends_at?: string|null,
     *     renewed_at?: string|null,
     *     content_introduction?: string|null,
     *     content_signature_disclaimer?: string|null,
     *     chapters?: array<array{
     *         title: string,
     *         content?: string|null,
     *         order?: int,
     *     }>,
     *     parties?: array<array{
     *         organization_user_id?: string|null,
     *         appears_as_party?: bool,
     *         is_signature_required?: bool,
     *         party_type: 'individual'|'organization'|\Enlivy\Enums\PartyTypes,
     *         identity_requirement?: 'contact'|'identity_document'|'civil_registry'
     *             |\Enlivy\Enums\Contract\PartyIdentityRequirements|null,
     *         party_citizenship?: string|null,
     *         birthdate?: string|null,
     *         birthplace?: string|null,
     *         identity_documents?: array<IdentityDocumentFields>|null,
     *         party_country_code: string,
     *         first_name: string,
     *         last_name: string,
     *         referenced_as_within_document?: string,
     *         role_in_organization?: string|null,
     *         organization_name?: string,
     *         organization_type?: string,
     *         contact_email_address?: string|null,
     *         contact_phone_number?: string|null,
     *         contact_phone_number_country_code?: string|null,
     *         order?: int,
     *         is_signed?: bool,
     *         information?: array<string, mixed>|null,
     *         organization_information?: array<string, mixed>|null,
     *     }>,
     *     signed_by_all_parties_at?: string|null,
     *     organization_contract_prefix_id?: string,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params What to send:
     * - `organization_contract_prefix_id`: the series the number comes from. The number is given at once, whatever the
     *   status, unless you send `number`
     * In some cases:
     * - `organization_contract_id` is required unless `category` is `core`, and a contract of the category core when
     *   required
     * - `number` is required unless `source` is `internal`
     * - `parties.*.identity_documents.*.id` is required without `kind`
     * - `parties.*.identity_documents.*.country_code` and `parties.*.identity_documents.*.information` are required
     *   with `kind`
     * - `parties.*.organization_name` and `parties.*.organization_type` are required when `party_type` is
     *   `organization`
     * - `organization_contract_prefix_id` is required when `source` is `internal` and `category` is `core`, and
     *   refused unless `source` is `internal`, and refused unless `category` is `core`
     * - `source_file_name` is refused with `organization_file_id`
     * - `parties.*.identity_documents` is refused when `party_type` is `organization`
     * - `parties.*.identity_documents.*.issued_on` and `parties.*.identity_documents.*.expiration_date` are refused
     *   when `kind` is `national_identifier`
     * - `parties.*.information` is refused unless `party_type` is `organization`
     * - `parties.*.organization_information` is refused when `party_type` is `individual`
     * - `signed_by_all_parties_at` is refused when `source` is `internal`
     */
    public function create(array $params, ?RequestOptions $opts = null): Contract
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var Contract */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /**
     * @param array{
     *     organization_contract_id?: string|null,
     *     organization_sender_user_id?: string,
     *     organization_receiver_user_id?: string,
     *     source_file_name?: string,
     *     organization_file_id?: string|null,
     *     organization_contract_status_id?: string,
     *     layout?: 'template_1'|null,
     *     category?: 'core'|'amendment'|'addenda'|'supplement'|\Enlivy\Enums\Contract\Categories|null,
     *     locale?: string,
     *     number?: string,
     *     source?: 'uploaded'|'internal'|\Enlivy\Enums\Contract\Sources,
     *     title?: string,
     *     sub_title?: string|null,
     *     direction?: 'inbound'|'outbound'|\Enlivy\Enums\Receipt\Directions,
     *     issued_at?: string,
     *     ends_at?: string|null,
     *     renewed_at?: string|null,
     *     content_introduction?: string|null,
     *     content_signature_disclaimer?: string|null,
     *     chapters?: array<array{
     *         id?: string|null,
     *         title?: string,
     *         content?: string|null,
     *         order?: int,
     *         _deleted?: bool,
     *     }>,
     *     parties?: array<array{
     *         id?: string|null,
     *         organization_user_id?: string|null,
     *         organization_contract_signature_id?: string|null,
     *         appears_as_party?: bool,
     *         is_signature_required?: bool,
     *         party_type?: 'individual'|'organization'|\Enlivy\Enums\PartyTypes,
     *         identity_requirement?: 'contact'|'identity_document'|'civil_registry'
     *             |\Enlivy\Enums\Contract\PartyIdentityRequirements|null,
     *         party_citizenship?: string|null,
     *         birthdate?: string|null,
     *         birthplace?: string|null,
     *         identity_documents?: array<IdentityDocumentFields>|null,
     *         party_country_code?: string,
     *         first_name?: string,
     *         last_name?: string,
     *         referenced_as_within_document?: string,
     *         role_in_organization?: string|null,
     *         organization_name?: string,
     *         organization_type?: string,
     *         contact_email_address?: string|null,
     *         contact_phone_number?: string|null,
     *         contact_phone_number_country_code?: string|null,
     *         order?: int,
     *         is_signed?: bool,
     *         information?: array<string, mixed>|null,
     *         organization_information?: array<string, mixed>|null,
     *         _deleted?: bool,
     *     }>,
     *     signed_by_all_parties_at?: string|null,
     *     organization_contract_prefix_id?: string,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params What to send:
     * - `organization_contract_prefix_id`: send it with every update of an `internal` contract of the category `core`,
     *   even of its title alone: it is asked for each time
     * Rows already stored:
     * - `chapters` and `parties`: a row with the `id` of a stored one changes it, one without `id` is added beside the
     *   stored ones, and one with `id` and `_deleted` is removed. What you leave out stays
     * - `parties.*.identity_documents`: what you send takes the place of every stored row, so send them all
     * In some cases:
     * - `organization_contract_id` is required unless `category` is `core`, and a contract of the category core when
     *   required
     * - `parties.*.identity_documents.*.id` is required without `kind`
     * - `parties.*.identity_documents.*.country_code` and `parties.*.identity_documents.*.information` are required
     *   with `kind`
     * - `parties.*.organization_name` is required when `party_type` is `organization`
     * - `organization_contract_prefix_id` is required when `source` is `internal` and `category` is `core`, and
     *   refused unless `source` is `internal`, and refused unless `category` is `core`
     * - `source_file_name` is refused with `organization_file_id`
     * - `parties.*.identity_documents` is refused when `party_type` is `organization`
     * - `parties.*.identity_documents.*.issued_on` and `parties.*.identity_documents.*.expiration_date` are refused
     *   when `kind` is `national_identifier`
     * - `parties.*.information` is refused unless `party_type` is `organization`
     * - `parties.*.organization_information` is refused when `party_type` is `individual`
     * - `signed_by_all_parties_at` is refused when `source` is `internal`
     */
    public function update(string $id, array $params, ?RequestOptions $opts = null): Contract
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var Contract */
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
     * List every entity that references this contract, in one paginated feed.
     *
     * Cancelling a contract deliberately leaves proposals, invoices, receipts, payslips, billing
     * schedules, scheduled payments and amendment contracts running — this is what to review to
     * decide what to close by hand.
     *
     * Each row carries the referencing entity itself under `item`, rendered by that entity's own
     * shape, plus its `liveness`. Facet counts per entity live in the response `meta.connections`,
     * reachable with `getMeta()`; an entity the caller may not view is listed with null counts.
     *
     * Parameters:
     * - `entity` (array) - Narrow to these kinds: proposal, invoice, receipt, payslip,
     *   billing_schedule, billing_scheduled_payment, contract
     * - `liveness` (string) - live, historical or trashed
     * - `limit` (int) - Page size
     * - `page` (int) - Page number
     *
     * @param array{
     *     liveness?: 'live'|'historical'|'trashed'|\Enlivy\Enums\Organization\ConnectionLiveness,
     *     entity?: array<'proposal'|'invoice'|'receipt'|'payslip'|'billing_schedule'|'billing_scheduled_payment'
     *         |'contract'>,
     *     limit?: int,
     *     page?: int,
     *     organization_id?: string|null,
     * } $params
     * @return Collection<Connection>
     */
    public function connections(string $id, array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateFilters($params, self::CONNECTION_FILTERS);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<Connection> */
        return $this->requestCollection(
            'GET',
            $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/connections"),
            $params,
            $opts,
            Connection::class,
        );
    }

    /** @param array{organization_id?: string|null} $params */
    public function downloadEvidence(string $id, array $params = [], ?RequestOptions $opts = null): DownloadedFile
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->requestRaw('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/download-evidence"), $params, $opts);
    }
}
