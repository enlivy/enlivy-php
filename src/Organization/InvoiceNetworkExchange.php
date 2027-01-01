<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;
use Enlivy\EnlivyObject;

/**
 * @property string $id
 * @property string $organization_id
 * @property string|null $organization_invoice_id
 * @property string $institution_id
 * @property string|null $institution_exchange_id
 * @property string|null $institution_exchange_message_id
 * @property string|null $institution_exchange_message_created_at
 * @property string|null $exchange_file_name
 * @property string|null $exchange_file_signature_name
 * @property string|null $exchange_file_pdf_name
 * @property string $direction
 * @property string $status
 * @property EnlivyObject|array $response_json
 * @property string $kind
 * @property string|null $responds_to_exchange_id
 * @property string|null $response
 * @property string|null $response_reason
 * @property string|null $response_note
 * @property string|null $resolution
 * @property string|null $resolved_at
 * @property string|null $rejection_reason
 * @property EnlivyObject|null $recording_suggestions
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property string|null $deleted_at
 * @property string|null $deleted_by_user_id
 * @property (EnlivyObject&object{data: mixed})|null $invoice
 * @property (EnlivyObject&object{data: mixed})|null $organization
 * @property mixed $parsed_data
 * @property mixed $tag_ids
 * @property mixed $tax_mapping
 */
class InvoiceNetworkExchange extends ApiResource
{
    public const ?string OBJECT_NAME = 'invoice_network_exchange';
}
