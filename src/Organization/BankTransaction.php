<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;
use Enlivy\EnlivyObject;

/**
 * @property string $id
 * @property string $organization_id
 * @property string $hash
 * @property string|null $title
 * @property float $amount
 * @property string $currency
 * @property string $direction
 * @property string|null $note
 * @property string|null $organization_bank_account_id
 * @property string|null $organization_sender_user_id
 * @property string|null $organization_receiver_user_id
 * @property string|null $sender_label
 * @property string|null $receiver_label
 * @property string|null $organization_bank_transaction_cost_type_id
 * @property string $state
 * @property string|null $stripe_payout_id
 * @property string|null $stripe_reporting_category
 * @property EnlivyObject|array|null $currency_conversion_information
 * @property string|null $deleted_at
 * @property string $source
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property (EnlivyObject&object{data: mixed})|null $bank_account
 * @property (EnlivyObject&object{state: mixed, entry: mixed, tax_filing_period: mixed, is_locked: mixed, locked_fields: mixed, reason: mixed, way_forward: mixed})|null $books
 * @property (EnlivyObject&object{data: mixed})|null $connection_entities
 * @property (EnlivyObject&object{data: mixed})|null $cost_type
 * @property (EnlivyObject&object{data: mixed})|null $deleted_by_user
 * @property (EnlivyObject&object{data: mixed})|null $organization
 * @property (EnlivyObject&object{candidates: mixed})|null $payment_candidates
 * @property mixed $tag_ids
 * @property (EnlivyObject&object{data: mixed})|null $tax_filing_period_payments
 */
class BankTransaction extends ApiResource
{
    public const ?string OBJECT_NAME = 'bank_transaction';
}
