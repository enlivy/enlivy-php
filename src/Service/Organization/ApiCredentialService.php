<?php

declare(strict_types=1);

namespace Enlivy\Service\Organization;

use Enlivy\Collection;
use Enlivy\EnlivyObject;
use Enlivy\Organization\ApiCredential;
use Enlivy\Service\AbstractService;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Service\Concern\HasIncludes;
use Enlivy\Util\RequestOptions;

/**
 * @phpstan-type SettingFields array{
 *     email_address?: string,
 *     email_address_name?: string,
 *     sender?: string,
 *     countries?: array<string>|null,
 * }
 */
class ApiCredentialService extends AbstractService
{
    use HasIncludes;
    use HasFilters;
    protected const string RESOURCE = 'api-credentials';
    protected const ?string RESOURCE_CLASS = ApiCredential::class;

    public const array AVAILABLE_INCLUDES = [
        'organization',
    ];

    public const array AVAILABLE_FILTERS = [];

    /**
     * @param array{
     *     limit?: int,
     *     page?: int,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     * @return Collection<ApiCredential>
     */
    public function list(array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params);
        $this->validateFilters($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<ApiCredential> */
        return $this->requestCollection('GET', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function retrieve(string $id, array $params = [], ?RequestOptions $opts = null): ApiCredential
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var ApiCredential */
        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts);
    }

    /**
     * @param array{
     *     name: string,
     *     service: 'smtp'|'deepl'|'openai'|'anthropic'|'amazon_ses'|'elastic_email'|'twilio',
     *     credentials: array{
     *         host?: string,
     *         port?: int,
     *         username?: string,
     *         password?: string,
     *         encryption?: 'tls'|'ssl',
     *         imap_host?: string|null,
     *         imap_port?: int|null,
     *         imap_encryption?: 'tls'|'ssl'|'starttls'|null,
     *         imap_username?: string|null,
     *         imap_password?: string|null,
     *         api_key?: string,
     *         key?: string,
     *         secret?: string,
     *         region?: string,
     *         account_sid?: string,
     *         auth_token?: string,
     *     },
     *     organization_user_id?: string|null,
     *     is_default?: bool,
     *     settings?: SettingFields|null,
     *     site_url?: string|null,
     *     supports?: string|null,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params What to send:
     * - `credentials`: `host`, `port`, `username`, `password` and `encryption` for `smtp`; `key`, `secret` and
     *   `region` for `amazon_ses`; `account_sid` and `auth_token` for `twilio`; `api_key` for the others
     * In some cases:
     * - `credentials.host`, `credentials.port`, `credentials.username`, `credentials.password` and
     *   `credentials.encryption` are required when `service` is `smtp`
     * - `credentials.api_key` is required when `service` is `openai`, `anthropic` or `elastic_email`
     * - `credentials.key`, `credentials.secret` and `credentials.region` are required when `service` is `amazon_ses`
     * - `credentials.account_sid`, `credentials.auth_token` and `settings.sender` are required when `service` is
     *   `twilio`
     * - `settings` is required when `service` is `smtp`, `amazon_ses`, `elastic_email` or `twilio`
     * - `settings.email_address` and `settings.email_address_name` are required when `service` is `smtp`, `amazon_ses`
     *   or `elastic_email`
     * - `credentials.imap_host`, `credentials.imap_port`, `credentials.imap_encryption`, `credentials.imap_username`
     *   and `credentials.imap_password` are refused unless `service` is `smtp`
     * - `organization_user_id` is refused when `service` is `twilio`
     * - `settings.countries` is taken for the service twilio
     */
    public function create(#[\SensitiveParameter] array $params, ?RequestOptions $opts = null): ApiCredential
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var ApiCredential */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /**
     * @param array{
     *     name?: string,
     *     service?: 'smtp'|'deepl'|'openai'|'anthropic'|'amazon_ses'|'elastic_email'|'twilio'|'',
     *     organization_user_id?: string|null,
     *     is_default?: bool,
     *     site_url?: string|null,
     *     supports?: string|null,
     *     credentials?: array{
     *         host?: string,
     *         port?: int,
     *         username?: string,
     *         password?: string,
     *         encryption?: 'tls'|'ssl',
     *         imap_host?: string|null,
     *         imap_port?: int|null,
     *         imap_encryption?: 'tls'|'ssl'|'starttls'|null,
     *         imap_username?: string|null,
     *         imap_password?: string|null,
     *         account_sid?: string,
     *         auth_token?: string,
     *         key?: string,
     *         secret?: string,
     *         region?: string,
     *         api_key?: string|null,
     *     }|null,
     *     settings?: SettingFields|null,
     *     synced_since_at?: string|null,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params In some cases:
     * - `credentials.key`, `credentials.secret` and `credentials.region` are required when `service` is `amazon_ses`
     * - `credentials.api_key` is required when `service` is `elastic_email`
     * - `settings` and `settings.email_address_name` are required beside credentials of `amazon_ses` or
     *   `elastic_email`
     * - `settings.email_address` is required beside credentials of `amazon_ses` or `elastic_email`, and refused for a
     *   connected Gmail account
     * - `service` is refused when it changes for an SMS service
     * - `organization_user_id` is refused when `service` is `twilio`
     * - `credentials` is refused for a connected Gmail account
     * - `credentials.host`, `credentials.port`, `credentials.username`, `credentials.password` and
     *   `credentials.encryption` are taken for the service smtp
     * - `credentials.imap_host`, `credentials.imap_port`, `credentials.imap_encryption`, `credentials.imap_username`
     *   and `credentials.imap_password` are refused unless `service` is `smtp`
     * - `credentials.account_sid`, `credentials.auth_token`, `settings.sender` and `settings.countries` are taken for
     *   the service twilio
     */
    public function update(string $id, #[\SensitiveParameter] array $params, ?RequestOptions $opts = null): ApiCredential
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var ApiCredential */
        return $this->request('PUT', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts);
    }

    /** @param array{organization_id?: string|null} $params */
    public function delete(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        return $this->request('DELETE', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts, EnlivyObject::class);
    }
}
