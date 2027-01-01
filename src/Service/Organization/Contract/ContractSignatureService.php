<?php

declare(strict_types=1);

namespace Enlivy\Service\Organization\Contract;

use Enlivy\Collection;
use Enlivy\DownloadedFile;
use Enlivy\EnlivyObject;
use Enlivy\Organization\ContractSignature;
use Enlivy\Service\AbstractService;
use Enlivy\Service\Concern\HasRestore;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Service\Concern\HasIncludes;
use Enlivy\Util\RequestOptions;

/**
 * @phpstan-type SignatureEventLogFields array{
 *     event: string,
 *     event_label: string,
 *     timestamp: string,
 * }
 * @phpstan-type EvidenceAuthenticationFields array{
 *     timestamp: string,
 *     ip_address: string,
 *     device_fingerprint: string,
 *     user_agent: string,
 *     session_id: string,
 *     geolocation: array{
 *         city?: string,
 *         country?: string,
 *         latitude?: int|float|string,
 *         longitude?: int|float|string,
 *     },
 *     browser_info: array{
 *         screen_resolution?: string,
 *         timezone?: string,
 *         language?: string,
 *         platform?: string,
 *         color_depth?: int,
 *         plugins?: array<mixed>,
 *     },
 * }
 * @phpstan-type EvidenceConsentFields array{
 *     timestamp: string,
 *     consent_text: string,
 *     document_hash?: string|null,
 *     checkboxes: array{
 *         electronic_signature?: bool,
 *         read_document?: bool,
 *         legally_binding?: bool,
 *     },
 *     interaction: array{
 *         time_spent_reading_seconds?: int,
 *         scrolled_to_bottom?: bool,
 *         max_scroll_percentage?: int,
 *         scroll_events?: array<array{timestamp?: int, percentage?: int}>,
 *         mouse_movements?: int,
 *         away_periods?: array<int>,
 *         tab_hidden_total_ms?: int,
 *     },
 * }
 * @phpstan-type EvidenceSignatureBiometricFields array{
 *     timestamp: string,
 *     method: 'draw'|'type'|'upload',
 *     canvas_size: string,
 *     pointer_type: 'mouse'|'touch'|'pen',
 *     drawing_duration_ms: int,
 *     stroke_count: int,
 *     avg_stroke_speed: int|float|string,
 *     strokes?: array<mixed>,
 * }
 */
class ContractSignatureService extends AbstractService
{
    use HasRestore;
    use HasIncludes;
    use HasFilters;

    protected const string RESOURCE = 'contract-signatures';
    protected const ?string RESOURCE_CLASS = ContractSignature::class;

    public const array AVAILABLE_INCLUDES = [
        'deleted_by_user',
        'organization',
        'organization_contract',
        'evidence_authentication',
        'evidence_consent',
        'evidence_signature_biometrics',
        'sign_session_url',
    ];

    public const array AVAILABLE_FILTERS = [
        'organization_contract_id',
    ];

    /**
     * @param array{
     *     organization_contract_id?: string,
     *     ids?: string|array<string>,
     *     limit?: int,
     *     page?: int,
     *     order_by?: string,
     *     order?: 'asc'|'desc',
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     * @return Collection<ContractSignature>
     */
    public function list(array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params);
        $this->validateFilters($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<ContractSignature> */
        return $this->requestCollection('GET', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function retrieve(string $id, array $params = [], ?RequestOptions $opts = null): ContractSignature
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var ContractSignature */
        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts);
    }

    /**
     * @param array{
     *     organization_contract_id: string,
     *     organization_contract_party_id: string,
     *     sign_session_required_confirmations?: array<'email'|'phone'|'legally_binding'
     *         |\Enlivy\Enums\Contract\SignatureSignSessionConfirmationTypes>|null,
     *     sign_session_signature_types?: array<'file_classic'|'file_electronic'|'draw'|'checkbox'
     *         |\Enlivy\Enums\Contract\SignatureSignSessionSignatureTypes>|null,
     *     sign_session_confirmations_at?: array<string, string>|null,
     *     signature_type?: 'file_classic'|'file_electronic'|'draw'|'checkbox'
     *         |\Enlivy\Enums\Contract\SignatureSignSessionSignatureTypes|null,
     *     signature_source?: 'admin_panel'|'user_flow'|\Enlivy\Enums\Contract\SignatureSources|null,
     *     is_signed?: bool,
     *     expires_at?: string|null,
     *     signature_events_log?: array<SignatureEventLogFields>|null,
     *     evidence_authentication?: EvidenceAuthenticationFields,
     *     evidence_consent?: EvidenceConsentFields,
     *     evidence_signature_biometrics?: EvidenceSignatureBiometricFields,
     *     signature_drawing?: \CURLFile|\CURLStringFile,
     *     signed_contract?: \CURLFile|\CURLStringFile,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params In some cases:
     * - `evidence_authentication.geolocation.city`, `evidence_authentication.geolocation.country`,
     *   `evidence_authentication.geolocation.latitude`, `evidence_authentication.geolocation.longitude`,
     *   `evidence_authentication.browser_info.screen_resolution`, `evidence_authentication.browser_info.timezone`,
     *   `evidence_authentication.browser_info.language`, `evidence_authentication.browser_info.platform`,
     *   `evidence_authentication.browser_info.color_depth` and `evidence_authentication.browser_info.plugins` are
     *   required with `evidence_authentication`
     * - `evidence_consent.checkboxes.electronic_signature`, `evidence_consent.checkboxes.read_document`,
     *   `evidence_consent.checkboxes.legally_binding`, `evidence_consent.interaction.time_spent_reading_seconds`,
     *   `evidence_consent.interaction.scrolled_to_bottom`, `evidence_consent.interaction.max_scroll_percentage`,
     *   `evidence_consent.interaction.scroll_events`, `evidence_consent.interaction.mouse_movements`,
     *   `evidence_consent.interaction.away_periods` and `evidence_consent.interaction.tab_hidden_total_ms` are
     *   required with `evidence_consent`
     * - `evidence_signature_biometrics.strokes` is required with `evidence_signature_biometrics`
     * - `is_signed`, `signature_drawing` and `signed_contract` are ignored when `signature_source` is `user_flow`
     */
    public function create(array $params, ?RequestOptions $opts = null): ContractSignature
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var ContractSignature */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /**
     * @param array{
     *     sign_session_required_confirmations?: array<'email'|'phone'|'legally_binding'
     *         |\Enlivy\Enums\Contract\SignatureSignSessionConfirmationTypes>|null,
     *     sign_session_signature_types?: array<'file_classic'|'file_electronic'|'draw'|'checkbox'
     *         |\Enlivy\Enums\Contract\SignatureSignSessionSignatureTypes>|null,
     *     sign_session_confirmations_at?: array<string, string>|null,
     *     signature_type?: 'file_classic'|'file_electronic'|'draw'|'checkbox'
     *         |\Enlivy\Enums\Contract\SignatureSignSessionSignatureTypes|null,
     *     signature_source?: 'admin_panel'|'user_flow'|\Enlivy\Enums\Contract\SignatureSources|null,
     *     status?: 'pending'|'sent'|'completed'|'expired'|'void'|\Enlivy\Enums\Contract\SignatureStatuses,
     *     is_signed?: bool,
     *     signed_at?: string|null,
     *     expires_at?: string|null,
     *     organization_contract_party_id?: string|null,
     *     signature_events_log?: array<SignatureEventLogFields>|null,
     *     evidence_authentication?: EvidenceAuthenticationFields,
     *     evidence_consent?: EvidenceConsentFields,
     *     evidence_signature_biometrics?: EvidenceSignatureBiometricFields,
     *     signature_drawing?: \CURLFile|\CURLStringFile,
     *     signed_contract?: \CURLFile|\CURLStringFile,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params Rows already stored:
     * - `signature_events_log` and `evidence_consent.interaction.scroll_events`: what you send takes the place of
     *   every stored row, so send them all
     * In some cases:
     * - `evidence_authentication.geolocation.city`, `evidence_authentication.geolocation.country`,
     *   `evidence_authentication.geolocation.latitude`, `evidence_authentication.geolocation.longitude`,
     *   `evidence_authentication.browser_info.screen_resolution`, `evidence_authentication.browser_info.timezone`,
     *   `evidence_authentication.browser_info.language`, `evidence_authentication.browser_info.platform`,
     *   `evidence_authentication.browser_info.color_depth` and `evidence_authentication.browser_info.plugins` are
     *   required with `evidence_authentication`
     * - `evidence_consent.checkboxes.electronic_signature`, `evidence_consent.checkboxes.read_document`,
     *   `evidence_consent.checkboxes.legally_binding`, `evidence_consent.interaction.time_spent_reading_seconds`,
     *   `evidence_consent.interaction.scrolled_to_bottom`, `evidence_consent.interaction.max_scroll_percentage`,
     *   `evidence_consent.interaction.scroll_events`, `evidence_consent.interaction.mouse_movements`,
     *   `evidence_consent.interaction.away_periods` and `evidence_consent.interaction.tab_hidden_total_ms` are
     *   required with `evidence_consent`
     * - `evidence_signature_biometrics.strokes` is required with `evidence_signature_biometrics`
     * - `is_signed`, `signature_drawing` and `signed_contract` are ignored when `signature_source` is `user_flow`
     */
    public function update(string $id, array $params, ?RequestOptions $opts = null): ContractSignature
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var ContractSignature */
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
     * `message` goes into the signing invitation. With no `method`, or `null`, the API chooses how it is sent.
     *
     * @param array{
     *     message?: string|null,
     *     method?: 'email'|'sms'|\Enlivy\Enums\MessageDelivery\MessageChannels|null,
     *     organization_id?: string|null,
     * } $params
     */
    public function send(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/send"), $params, $opts, EnlivyObject::class);
    }

    /** @param array{organization_id?: string|null} $params */
    public function downloadEvidence(string $id, array $params = [], ?RequestOptions $opts = null): DownloadedFile
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->requestRaw('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/download-evidence"), $params, $opts);
    }
}
