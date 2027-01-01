<?php

declare(strict_types=1);

namespace Enlivy\Service;

use Enlivy\AppRegistrationRequest;
use Enlivy\Collection;
use Enlivy\EnlivyObject;
use Enlivy\Service\Concern\HasIncludes;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Util\RequestOptions;

/**
 * Apps an agent drafts for its person, under `/users/{user}/app-registration-requests`. The agent
 * (an OAuth token with the `apps:draft` scope) drafts, reads, cancels and claims the requests its own
 * client made; the person's API key reaches all of their requests the same way. The person approves
 * in the dashboard, at the request's `approval_url`; approving answers no API credential. Approval
 * registers the App, publishes revision 1, makes
 * its OAuth client when the manifest uses OAuth or a data connector, and installs it in the
 * organization the draft names, with the permissions the person left on. A request lapses after 24 hours.
 *
 * A draft carries the bundle (`manifest`, `documents`), `organization_id`, `redirect_uris`, the
 * `permissions` to grant and a `recipient_key` (an X25519 public key, base64url without padding).
 * `claim()` answers the created ids and `sealed_secrets`, once; the sealed copies are then erased.
 * The sealed shape is `GET /discovery/apps/schemas/sealed_secret`; the SDK does not open it.
 *
 * @phpstan-type PermissionFields array{
 *     oauth_scopes: array<string>,
 *     connector_capabilities: array<string>,
 *     context_fields: array<'organization_user_id'|'helpdesk_conversation_id'|'organization_report_id'
 *         |'organization_invoice_id'|'organization_billing_schedule_id'|'actor_email'|'actor_name'>,
 * }
 */
class AppRegistrationRequestService extends AbstractService
{
    use HasIncludes;
    use HasFilters;

    protected const ?string RESOURCE_CLASS = AppRegistrationRequest::class;

    public const array AVAILABLE_INCLUDES = [];

    public const array AVAILABLE_FILTERS = [];

    /**
     * @param array{limit?: int, page?: int} $params
     * @return Collection<AppRegistrationRequest>
     */
    public function list(string $userId, array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateFilters($params);
        $this->validateIncludes($params);

        /** @var Collection<AppRegistrationRequest> */
        return $this->requestCollection('GET', "/users/{$this->segment($userId)}/app-registration-requests", $params, $opts);
    }

    public function retrieve(string $userId, string $id, array $params = [], ?RequestOptions $opts = null): AppRegistrationRequest
    {
        $this->validateIncludes($params);

        /** @var AppRegistrationRequest */
        return $this->request('GET', "/users/{$this->segment($userId)}/app-registration-requests/{$this->segment($id)}", $params, $opts);
    }

    /**
     * @param array{
     *     manifest: array<string, mixed>|\stdClass,
     *     documents: array<string, mixed>|\stdClass,
     *     organization_id: string,
     *     redirect_uris: array<string>,
     *     permissions: PermissionFields,
     *     recipient_key: string,
     * } $params What to send:
     * - `documents`: each document under its key, and `new \stdClass` for none, since an empty array is sent as a list
     * - `recipient_key`: an X25519 public key of your own, 32 bytes in base64url, which the secrets are sealed to
     */
    public function create(string $userId, array $params, ?RequestOptions $opts = null): AppRegistrationRequest
    {
        /** @var AppRegistrationRequest */
        return $this->request('POST', "/users/{$this->segment($userId)}/app-registration-requests", $params, $opts);
    }

    /**
     * The checks a draft would meet, with nothing stored: `valid` true, or a 422 naming what is wrong.
     *
     * @param array{
     *     manifest: array<string, mixed>|\stdClass,
     *     documents: array<string, mixed>|\stdClass,
     *     organization_id: string,
     *     redirect_uris: array<string>,
     *     permissions: PermissionFields,
     * } $params What to send:
     * - `documents`: each document under its key, and `new \stdClass` for none, since an empty array is sent as a list
     */
    public function validate(string $userId, array $params, ?RequestOptions $opts = null): EnlivyObject
    {
        return $this->request('POST', "/users/{$this->segment($userId)}/app-registration-requests/validate", $params, $opts, EnlivyObject::class);
    }

    public function cancel(string $userId, string $id, ?RequestOptions $opts = null): AppRegistrationRequest
    {
        /** @var AppRegistrationRequest */
        return $this->request('POST', "/users/{$this->segment($userId)}/app-registration-requests/{$this->segment($id)}/cancel", null, $opts);
    }

    /**
     * Collect an approved draft's `user_app_id`, `oauth_client_id`, `organization_app_installation_id`
     * and `sealed_secrets`, once.
     */
    public function claim(string $userId, string $id, ?RequestOptions $opts = null): AppRegistrationRequest
    {
        /** @var AppRegistrationRequest */
        return $this->request('POST', "/users/{$this->segment($userId)}/app-registration-requests/{$this->segment($id)}/claim", null, $opts);
    }
}
