<?php

declare(strict_types=1);

namespace Enlivy;

use Enlivy\Auth\ClientPortalAuth;
use Enlivy\Exception\ApiException;
use Enlivy\Exception\InvalidArgumentException;
use Enlivy\HttpClient\CurlClient;
use Enlivy\HttpClient\HttpClientInterface;
use Enlivy\Service\ClientPortal\PortalServiceFactory;
use Enlivy\Util\RequestOptions;
use Enlivy\Util\Settings;

/**
 * Client for the Enlivy Customer Portal API.
 *
 * Authenticates using a client portal session token and provides
 * access to portal-specific endpoints.
 *
 * Usage:
 *   $portal = new EnlivyPortalClient([
 *       'portal_token' => 'session-uuid-token',
 *       'organization_id' => 'org_xxx',
 *   ]);
 *   $invoices = $portal->invoices->list();
 *
 * @property Service\ClientPortal\ProfileService $profile
 * @property Service\ClientPortal\InvoiceService $invoices
 * @property Service\ClientPortal\ReceiptService $receipts
 * @property Service\ClientPortal\PayslipService $payslips
 * @property Service\ClientPortal\ContractService $contracts
 * @property Service\ClientPortal\NetworkExchangeService $networkExchanges
 * @property Service\ClientPortal\ReportService $reports
 * @property Service\ClientPortal\ReportSchemaService $reportSchemas
 * @property Service\ClientPortal\GuidelineService $guidelines
 * @property Service\ClientPortal\PlaybookService $playbooks
 * @property Service\ClientPortal\BillingPackageService $billingPackages
 * @property Service\ClientPortal\BillingScheduleService $billingSchedules
 * @property Service\ClientPortal\ProposalService $proposals
 * @property Service\ClientPortal\PaymentMethodService $paymentMethods
 * @property Service\ClientPortal\ProjectService $projects
 * @property Service\ClientPortal\ProspectService $prospects
 * @property Service\ClientPortal\HelpdeskConversationService $helpdeskConversations
 * @property Service\ClientPortal\HelpdeskAttachmentService $helpdeskAttachments
 * @property Service\ClientPortal\PipelineService $pipelines
 * @property Service\ClientPortal\ProspectActivityService $prospectActivities
 * @property Service\ClientPortal\ProjectMemberService $projectMembers
 * @property Service\ClientPortal\WorkingTimeDayService $workingTimeDays
 * @property Service\ClientPortal\EngagementService $engagement
 * @property Service\ClientPortal\SessionService $session
 */
class EnlivyPortalClient implements EnlivyClientInterface
{
    private readonly string $apiBase;
    private readonly ?string $organizationId;
    private readonly ApiRequestor $requestor;
    private readonly PortalServiceFactory $serviceFactory;

    /**
     * @param array{
     *     portal_token?: string|null,
     *     organization_id?: string,
     *     api_base?: string,
     *     http_client?: HttpClientInterface,
     *     max_retries?: int,
     *     timeout?: int,
     *     api_version?: string,
     *     max_retry_after?: int,
     * } $config
     *
     * @throws InvalidArgumentException When a setting is unknown or malformed, or there is no portal token
     */
    public function __construct(#[\SensitiveParameter] array $config = [])
    {
        Settings::assertKnown($config, Settings::PORTAL_CLIENT);

        $portalToken = array_key_exists('portal_token', $config) ? $config['portal_token'] : Enlivy::getPortalToken();

        if (empty($portalToken)) {
            throw new InvalidArgumentException(
                'You must provide "portal_token" in the client configuration or via Enlivy::setPortalToken().'
                . (array_key_exists('portal_token', $config) && Enlivy::getPortalToken() ? ' A credential named in the configuration counts as given, also as null: leave the key out to use the one set globally.' : ''),
            );
        }

        $this->apiBase = rtrim($config['api_base'] ?? Enlivy::getApiBase(), '/');
        Enlivy::assertApiBase($this->apiBase);
        $this->organizationId = $config['organization_id'] ?? Enlivy::getOrganizationId();

        $apiVersion = $config['api_version'] ?? Enlivy::getApiVersion();
        Enlivy::assertApiVersion($apiVersion);

        $httpClient = $config['http_client'] ?? new CurlClient();
        $authHandler = new ClientPortalAuth($portalToken);

        $this->requestor = new ApiRequestor(
            authHandler: $authHandler,
            httpClient: $httpClient,
            apiBase: $this->apiBase,
            maxRetries: $config['max_retries'] ?? Enlivy::getMaxNetworkRetries(),
            timeout: $config['timeout'] ?? Enlivy::getTimeout(),
            apiVersion: $apiVersion,
            maxRetryAfter: $config['max_retry_after'] ?? Enlivy::getMaxRetryAfter(),
        );

        $this->serviceFactory = new PortalServiceFactory($this);
    }

    public function __get(string $name): mixed
    {
        return $this->serviceFactory->getService($name);
    }

    /**
     * Calls an operation, or gives one a parameter, that the SDK does not cover yet. Credentials, version, retries and
     * exceptions are those of every call. The path is the whole one after the API's address, the organization included, so
     * `RequestOptions(organizationId:)` has no effect on it. It answers JSON alone: a file or a page throws `ApiException`.
     *
     * @param array<int|string, mixed> $params
     *
     * @throws InvalidArgumentException When the path could reach another host, or another path than the one written
     * @throws ApiException When the answer is a failure, a redirect, or not JSON
     */
    public function rawRequest(string $method, string $path, #[\SensitiveParameter] array $params = [], ?RequestOptions $opts = null): ApiResponse
    {
        return $this->requestor->rawRequest($method, $path, $params, $opts);
    }

    /**
     * @internal
     */
    public function getRequestor(): ApiRequestor
    {
        return $this->requestor;
    }

    public function getOrganizationId(): ?string
    {
        return $this->organizationId;
    }

    public function getApiBase(): string
    {
        return $this->apiBase;
    }
}
