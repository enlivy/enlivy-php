<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;
use Enlivy\EnlivyObject;

/**
 * @property string $id
 * @property string $organization_id
 * @property string|null $organization_invoice_id
 * @property string|null $organization_receipt_prefix_id
 * @property string|null $organization_bank_account_id
 * @property string|null $organization_sender_user_id
 * @property string|null $organization_receiver_user_id
 * @property string|null $organization_contract_id
 * @property string $receipt_number
 * @property string $status
 * @property string $currency
 * @property float $sub_total
 * @property float $discount
 * @property float $tax_total
 * @property float $total
 * @property string $direction
 * @property string $source
 * @property bool $is_reverse
 * @property string|null $file_extension
 * @property string|null $issued_at
 * @property string|null $due_at
 * @property string|null $paid_at
 * @property string|null $finalized_at
 * @property bool $is_tax_charged
 * @property string|null $billing_period_started_at
 * @property string|null $billing_period_ended_at
 * @property string $type
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property string|null $deleted_at
 * @property bool $has_file
 * @property (EnlivyObject&object{data: mixed})|null $bank_account
 * @property (EnlivyObject&object{data: mixed})|null $bank_transactions
 * @property (EnlivyObject&object{state: mixed, entry: mixed, tax_filing_period: mixed, is_locked: mixed, locked_fields: mixed, reason: mixed, way_forward: mixed})|null $books
 * @property (EnlivyObject&object{data: mixed})|null $contract
 * @property (EnlivyObject&object{data: mixed})|null $deleted_by_user
 * @property (EnlivyObject&object{data: mixed})|null $invoice
 * @property (EnlivyObject&object{data: mixed})|null $organization
 * @property (EnlivyObject&object{data: mixed})|null $receipt_prefix
 * @property (EnlivyObject&object{data: mixed})|null $receiver_user
 * @property (EnlivyObject&object{data: mixed})|null $sender_user
 * @property mixed $tag_ids
 * @property (EnlivyObject&object{data: mixed})|null $taxes
 */
class Receipt extends ApiResource
{
    public const ?string OBJECT_NAME = 'receipt';
}
