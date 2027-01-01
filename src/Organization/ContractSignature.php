<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;
use Enlivy\EnlivyObject;

/**
 * @property string $id
 * @property string $organization_id
 * @property string $organization_contract_id
 * @property string|null $sign_session_token
 * @property array|null $sign_session_required_confirmations
 * @property array|null $sign_session_signature_types
 * @property EnlivyObject|array|null $sign_session_confirmations_at
 * @property string|null $signature_type
 * @property string|null $signature_source
 * @property bool $is_signed
 * @property string|null $signed_document_hash
 * @property bool $has_signature_image
 * @property bool $has_signature_events_log
 * @property bool $has_evidence_authentication
 * @property bool $has_evidence_consent
 * @property bool $has_evidence_signature_biometrics
 * @property string|null $status
 * @property string|null $expires_at
 * @property string|null $organization_contract_party_id
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property string|null $deleted_at
 * @property string|null $deleted_by_user_id
 * @property (EnlivyObject&object{data: mixed})|null $deleted_by_user
 * @property mixed $evidence_authentication
 * @property mixed $evidence_consent
 * @property mixed $evidence_signature_biometrics
 * @property (EnlivyObject&object{data: mixed})|null $organization
 * @property (EnlivyObject&object{data: mixed})|null $organization_contract
 * @property mixed $sign_session_url
 */
class ContractSignature extends ApiResource
{
    public const ?string OBJECT_NAME = 'contract_signature';
}
