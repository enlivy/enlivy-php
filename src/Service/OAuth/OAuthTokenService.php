<?php

declare(strict_types=1);

namespace Enlivy\Service\OAuth;

use Enlivy\EnlivyObject;
use Enlivy\OAuthToken;
use Enlivy\Service\AbstractService;
use Enlivy\Util\RequestOptions;

class OAuthTokenService extends AbstractService
{
    /**
     * @param array{
     *     grant_type: 'authorization_code'|'refresh_token'|'urn:ietf:params:oauth:grant-type:device_code',
     *     client_id: string,
     *     client_secret?: string|null,
     *     code?: string,
     *     redirect_uri?: string,
     *     code_verifier?: string|null,
     *     provider_account_id?: string|null,
     *     provider_account_label?: string|null,
     *     device_name?: string|null,
     *     refresh_token?: string,
     *     scope?: string|null,
     *     device_code?: string,
     * } $params In some cases:
     * - `code` and `redirect_uri` are required when `grant_type` is `authorization_code`
     * - `refresh_token` is required when `grant_type` is `refresh_token`
     * - `device_code` is required when `grant_type` is `urn:ietf:params:oauth:grant-type:device_code`
     */
    public function create(#[\SensitiveParameter] array $params, ?RequestOptions $opts = null): OAuthToken
    {
        /** @var OAuthToken */
        return $this->request('POST', '/oauth/token', $params, $opts, OAuthToken::class);
    }

    /**
     * @param array{
     *     token: string,
     *     client_id: string,
     *     token_type_hint?: 'access_token'|'refresh_token'|null,
     *     client_secret?: string|null,
     * } $params
     */
    public function revoke(#[\SensitiveParameter] array $params, ?RequestOptions $opts = null): EnlivyObject
    {
        return $this->request('POST', '/oauth/token/revoke', $params, $opts, EnlivyObject::class);
    }

    /**
     * Start a device sign-in (RFC 8628) for a public client: `client_id` and an optional `scope`.
     * Answers `device_code`, `user_code`, `verification_uri`, `verification_uri_complete`,
     * `expires_in` and `interval`. Show the person the code and the address, then poll `create()`
     * with `grant_type` `urn:ietf:params:oauth:grant-type:device_code`, `device_code` and `client_id`
     * every `interval` seconds; until they approve it answers a 400 whose body `error` is
     * `authorization_pending` (or `slow_down`, then wait longer), and `access_denied` or
     * `expired_token` end the wait.
     *
     * @param array{
     *     client_id: string,
     *     scope?: string|null,
     *     device_name?: string|null,
     * } $params
     */
    public function deviceCode(#[\SensitiveParameter] array $params, ?RequestOptions $opts = null): EnlivyObject
    {
        return $this->request('POST', '/oauth/device/code', $params, $opts, EnlivyObject::class);
    }

    public function me(?RequestOptions $opts = null): EnlivyObject
    {
        return $this->request('GET', '/oauth/me', null, $opts, EnlivyObject::class);
    }
}
