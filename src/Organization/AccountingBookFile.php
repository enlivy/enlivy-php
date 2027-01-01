<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;
use Enlivy\EnlivyObject;

/**
 * @property string $id
 * @property string $organization_id
 * @property string $book_document_kind
 * @property EnlivyObject|array{} $parameters
 * @property string $format
 * @property string $locale
 * @property string $retention
 * @property string $origin
 * @property bool $is_standing
 * @property string $date_from
 * @property string $date_to
 * @property string|null $organization_accounting_fiscal_year_id
 * @property bool $is_draft
 * @property string|null $signed_hash
 * @property bool $is_superseded
 * @property string|null $book_document_edition
 * @property string|null $document_hash
 * @property string $program_version
 * @property string $status
 * @property int|null $row_count
 * @property string|null $file_name
 * @property int|null $file_size
 * @property string|null $content_hash
 * @property string|null $file_removed_at
 * @property string|null $error
 * @property string|null $available_until
 * @property string|null $keep_until
 * @property string|null $replaces_organization_accounting_book_file_id
 * @property string|null $replaced_by_organization_accounting_book_file_id
 * @property string|null $replaced_at
 * @property string|null $replacement_reason
 * @property EnlivyObject|null $replacement
 * @property string|null $disposition_number
 * @property string|null $disposition_date
 * @property string|null $signed_copy_of_organization_accounting_book_file_id
 * @property string|null $signed_by_name
 * @property string|null $signed_by_capacity
 * @property string|null $signed_on
 * @property string|null $signature_kind
 * @property string|null $signature_assurance
 * @property array|null $signatures
 * @property bool|null $statement_matches_signatures
 * @property array $statement_warnings
 * @property bool|null $matches_listing
 * @property string|null $confirmed_same_listing_at
 * @property string|null $started_at
 * @property string|null $completed_at
 * @property string|null $created_by_user_id
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property string|null $deleted_at
 * @property string|null $deleted_by_user_id
 * @property string|null $deletion_reason
 * @property string|null $deletion_note
 * @property (EnlivyObject&object{data: mixed})|null $created_by_user
 * @property (EnlivyObject&object{data: mixed})|null $deleted_by_user
 * @property (EnlivyObject&object{data: mixed})|null $organization
 * @property (EnlivyObject&object{data: mixed})|null $organization_accounting_fiscal_year
 */
class AccountingBookFile extends ApiResource
{
    public const ?string OBJECT_NAME = 'accounting_book_file';
}
