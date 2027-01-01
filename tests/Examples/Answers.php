<?php

declare(strict_types=1);

namespace Enlivy\Tests\Examples;

use Enlivy\HttpClient\HttpRequest;

/** Builds what the API answers: the fields contract.json names of the record, and only the includes asked for. */
final class Answers
{
    /** A value by the name of its field, or by its record and its name, where a plain one does not lead an example on. */
    private const array VALUES = [
        'id' => 'id_xxx',
        'status' => 'approved',
        'currency' => 'EUR',
        'country_code' => 'RO',
        'abilities' => ['view'],
        'account_information' => ['iban' => 'RO49AAAA1B31007593840000', 'swift' => 'BTRLRO22', 'email' => 'paypal@example.com', 'account_id' => 'acct_xxx'],
        'author_portal_access' => ['can_edit' => true, 'can_edit_until' => null],
        'blockers' => [],
        'changed_fields' => ['status'],
        'columns' => [['stage' => ['title_lang_map' => ['en' => 'Title']], 'total_count' => 1, 'prospects' => [['id' => 'org_pros_xxx', 'title' => 'Title']]]],
        'customer_portal_base_url' => 'https://portal.example.com',
        'email_sending' => ['connected' => true, 'provider' => 'smtp', 'from_address' => 'billing@example.com', 'inherited' => false],
        'entries' => ['remaining' => 0],
        'extension' => 'pdf',
        'input_data' => [['field_key' => 'note', 'type' => 'text', 'title' => 'Note']],
        'input_target_entity' => 'invoice',
        'inbox_defaults' => ['quarantine_score_threshold' => ['value' => 50]],
        'lifecycle' => ['auto_resolve' => ['due_at' => null], 'reply_target' => ['status' => 'running']],
        'locale_list' => ['en'],
        'method' => 'PUT',
        'new_values' => ['status' => 'paid'],
        'old_values' => ['status' => 'pending'],
        'payment_qr_types' => ['sepa'],
        'permissions' => ['invoices'],
        'price_map' => ['EUR' => '10.00'],
        'remaining' => 0,
        'report_map' => ['org_rep_sch_f_revenue' => 1000, 'org_rep_sch_f_deals' => 5, 'id_xxx' => 1],
        'sent_cc' => ['cc@example.com'],
        'signals' => ['email'],
        'skipped' => [['count' => 1, 'message' => 'Message']],
        'state' => 'unconfirmed',
        'succeeded' => 0,
        'summary_json' => ['is_resumable' => true],
        'tag_ids' => ['org_tag_xxx'],
        'url' => 'https://files.example.com/id_xxx',
        'Connection.item' => ['data' => ['id' => 'id_xxx']],
        'TaskFeedEntry.kind' => 'comment',
        'UserClientPortalSession.status' => 'success',
    ];

    /** The objects of a record that are a list of them. */
    private const array LISTS = ['access', 'entities', 'granted_by', 'money', 'parts', 'reconciliations', 'results', 'returns'];

    /** The includes the API answers unasked. */
    private const array UNASKED = [
        'BillingPackageContractTemplate' => ['sections', 'parties'],
        'BillingPackageGroup' => ['items'],
        'BillingPackageGroupItem' => ['product'],
        'BillingPackagePaymentPlan' => ['phases'],
        'BillingPackagePaymentPlanPhase' => ['line_items'],
        'BillingPackageSubscriptionTerms' => ['items'],
        'BillingSchedulePhase' => ['line_items'],
        'CashRegisterZReport' => ['taxes'],
        'Connection' => ['item'],
        'ProposalContract' => ['contract'],
        'ProposalPayment' => ['line_items'],
        'ProspectDuplicate' => ['organization_prospect'],
        'TaskBoardColumn' => ['organization_task_stage', 'tasks'],
        'TaskFeedEntry' => ['comment', 'event'],
        'TaskParticipant' => ['organization_user'],
        'ClientPortal.OrganizationBillingSchedule' => ['phases'],
        'ClientPortal.OrganizationBillingSchedulePhase' => ['line_items'],
        'ClientPortal.OrganizationContract' => ['abilities'],
        'ClientPortal.OrganizationProject' => ['access', 'available_pipelines'],
        'ClientPortal.OrganizationProjectMember' => ['organization_user'],
        'Fpm.OrganizationProposalContract' => ['contract'],
        'Fpm.OrganizationProposalPayment' => ['line_items'],
    ];

    /** What the contract says nothing of: an operation outside it, or one whose answer the document leaves open. */
    private const array UNSTATED = [
        'GET /discovery/apps' => ['start_here' => [['step' => 1, 'sections' => ['overview']]]],
        'GET */misc/determine-is-*-blocked' => ['is_blocked' => true, 'type' => 'email', 'source' => 'organization', 'value' => 'id_xxx', 'reason' => null],
        'GET */network-exchanges/*/tax-mapping' => ['treatments' => [['category' => 'S', 'rate' => 21, 'suggestion' => 'candidates', 'vouched' => true, 'candidates' => [['organization_tax_rate_id' => 'org_tax_rt_xxx', 'confidence' => 95]]]]],
        'GET */tenant-billing/billing-identity' => ['is_custom' => true, 'effective' => ['name' => 'Acme']],
        'GET */user-roles/*/abilities' => [['id' => null, 'ability' => 'invoices.manage']],
        'GET /users/*/install-requests' => self::INSTALL_REQUEST,
        'GET /users/*/webhook-secret' => ['rotated_at' => '2026-07-01T10:00:00Z', 'previous_secret_valid_until' => null],
        'GET /users/*/app-registration-requests/*' => self::REGISTRATION_REQUEST,
        'GET /users/*/apps*' => self::APP,
        'GET /user-client-portal/session/candidate-users' => ['id' => 'org_user_xxx', 'name' => 'Name'],
        'POST */app-install-requests' => self::INSTALL_REQUEST,
        'POST */app-installations' => ['id' => 'org_ai_xxx', 'status' => 'active', 'connect_url' => null, 'adds' => []],
        'POST */files' => ['id' => 'org_file_xxx', 'name' => 'Document', 'extension' => 'pdf', 'file_name' => 'file.pdf', 'url' => 'https://files.example.com/id_xxx', 'method' => 'PUT', 'expires_at' => '2026-07-01T10:00:00Z'],
        'POST */service-integration/*/connect' => ['request_url' => 'https://api.enlivy.com/oauth/start', 'request_data' => ['state' => 'state_xxx']],
        'POST /user-client-portal/session/bind-user' => ['id' => 'org_ucps_xxx', 'status' => 'success'],
        'POST /users/*/app-registration-requests/*/claim' => ['sealed_secrets' => [['kind' => 'kind', 'for' => 'for']]] + self::REGISTRATION_REQUEST,
        'POST /users/*/app-registration-requests' => self::REGISTRATION_REQUEST,
        'POST /users/*/apps/validate' => ['valid' => false, 'issues' => [['code' => 'code', 'message' => 'Message']]],
        'POST /users/*/oauth-clients*' => ['oauth_client' => ['id' => 'oac_xxx', 'sealed_secret' => []]],
        'POST /users/*/webhook-secret/rotate' => ['secret' => null, 'sealed_secret' => [], 'rotated_at' => null, 'previous_secret_valid_until' => null],
        'POST /users/*/revisions' => ['id' => 'uaprev_xxx', 'revision' => 2, 'version' => '1.1.0'],
        'POST /users/*/apps' => self::APP,
    ];

    private const array APP = ['id' => 'uapp_xxx', 'revisions' => [], 'installations' => []];

    private const array INSTALL_REQUEST = ['id' => 'org_air_xxx', 'organization_id' => 'org_xxx', 'status' => 'pending', 'manifest_version' => '1.0.0', 'organization_app_installation_id' => null];

    private const array REGISTRATION_REQUEST = ['id' => 'uarr_xxx', 'status' => 'approved', 'approval_url' => 'https://app.example.com', 'user_app_id' => 'uapp_xxx', 'oauth_client_id' => 'oac_xxx', 'organization_app_installation_id' => 'org_ai_xxx'];

    /** @var array<string, array{fields?: list<string>, includes?: array<string, mixed>, objects?: array<string, mixed>}> */
    private readonly array $records;

    /** @var array<string, array<string, mixed>> */
    private readonly array $operations;

    /** @var array<string, true>|null */
    private ?array $names = null;

    public function __construct(private readonly Contract $contract, string $file)
    {
        ['records' => $this->records, 'operations' => $this->operations] = json_decode((string) file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
    }

    /** @return array<string, mixed> The record the operation answers */
    public function to(HttpRequest $request): array
    {
        $name = $this->contract->operation($request) ?? $request->method . ' ' . parse_url($request->url, PHP_URL_PATH);

        foreach (self::UNSTATED as $pattern => $answer) {
            if (fnmatch($pattern, $name)) {
                return $answer;
            }
        }

        parse_str((string) parse_url($request->url, PHP_URL_QUERY), $query);
        $asked = $query['include'] ?? json_decode($request->body ?? '[]', true)['include'] ?? [];

        return $this->record($this->operations[$name]['answers'] ?? ['fields' => ['status']], is_string($asked) ? explode(',', $asked) : $asked);
    }

    /** Whether any record holds a field or an include of this name. */
    public function know(string $name): bool
    {
        $this->names ??= self::namesIn([$this->records, self::UNSTATED, self::VALUES, array_column($this->operations, 'answers')]);

        return isset($this->names[$name]);
    }

    /**
     * @param string|array<string, mixed> $record A record by its name, or an object by what it holds
     * @param list<string> $asked
     * @return array<string, mixed>
     */
    private function record(string|array $record, array $asked): array
    {
        $holder = is_string($record) ? $record : '';
        $held = is_string($record) ? $this->records[$record] : $record;
        $asked = [...$asked, ...self::UNASKED[$holder] ?? []];
        $answer = [];

        foreach ($held['fields'] ?? [] as $name) {
            $object = $held['objects'][$name] ?? null;
            $answer[$name] = self::VALUES["{$holder}.{$name}"] ?? self::VALUES[$name] ?? ($object === null ? self::value($name) : self::listed(in_array($name, self::LISTS, true), $this->record($object, [])));
        }

        foreach ($held['includes'] ?? [] as $name => $include) {
            $within = array_filter($asked, static fn(string $path): bool => $path === $name || str_starts_with($path, "{$name}."));

            if ($within === []) {
                continue;
            }

            $nested = array_values(array_filter(array_map(static fn(string $path): string => substr($path, strlen($name) + 1), $within)));
            $value = $include === null ? self::VALUES["{$holder}.{$name}"] ?? self::value($name) : $this->record($include, $nested);
            // The API wraps a record it includes, and answers a value as it is
            $answer[$name] = is_string($include) ? ['data' => self::listed(preg_match('/[^su]s$/', $name) === 1, $value)] : $value;
        }

        return $answer;
    }

    /**
     * @param array<string, mixed> $value
     * @return array<int|string, mixed>
     */
    private static function listed(bool $isList, array $value): array
    {
        return $isList ? [$value] : $value;
    }

    private static function value(string $name): mixed
    {
        return self::VALUES[$name] ?? match (true) {
            str_ends_with($name, '_lang_map') => ['en' => 'Text'],
            str_ends_with($name, '_ids') => ['id_xxx'],
            str_ends_with($name, '_id') => 'id_xxx',
            str_ends_with($name, '_at') => '2026-07-01T10:00:00Z',
            preg_match('/_(on|date|from|to|start|end)$/', $name) === 1 => '2026-07-01',
            preg_match('/^(is|has|can|was|will)_/', $name) === 1 => true,
            default => '1',
        };
    }

    /**
     * @param array<int|string, mixed> $held
     * @return array<string, true>
     */
    private static function namesIn(array $held): array
    {
        $names = [];

        foreach ($held as $key => $value) {
            $names[] = is_array($value) ? [$key => true] + self::namesIn($value) : [$key => true, (is_string($value) ? $value : '') => true];
        }

        return array_replace(...$names, ...[[]]);
    }
}
