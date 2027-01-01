<?php

declare(strict_types=1);

namespace Enlivy\Service;

use Enlivy\EnlivyObject;
use Enlivy\User;
use Enlivy\Service\AbstractService;
use Enlivy\Service\Concern\HasIncludes;
use Enlivy\Util\RequestOptions;

class UserService extends AbstractService
{
    use HasIncludes;

    protected const ?string RESOURCE_CLASS = User::class;

    public const array AVAILABLE_INCLUDES = [
        'organizations',
    ];

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>} $params */
    public function retrieve(string $id, array $params = [], ?RequestOptions $opts = null): User
    {
        $this->validateIncludes($params);

        /** @var User */
        return $this->request('GET', "/users/{$this->segment($id)}", $params, $opts);
    }

    /**
     * Accepts `username`, `first_name`, `last_name`, `name`, `locale`, `country_code` and
     * `timezone`; any other field is ignored. Email, phone and password are changed in the
     * Enlivy app.
     *
     * @param array{
     *     first_name?: string,
     *     last_name?: string,
     *     name?: string,
     *     username?: string,
     *     locale?: string,
     *     country_code?: string,
     *     timezone?: string,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     * } $params
     */
    public function update(string $id, array $params, ?RequestOptions $opts = null): User
    {
        $this->validateIncludes($params);

        /** @var User */
        return $this->request('PUT', "/users/{$this->segment($id)}", $params, $opts);
    }

    /** @param array{date_from?: string, date_to?: string} $params */
    public function sendSummaryEmail(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        return $this->request('GET', "/users/{$this->segment($id)}/summary-email", $params, $opts, EnlivyObject::class, isRepeatable: false);
    }
}
