<?php

declare(strict_types=1);

namespace Enlivy\Service;

use Enlivy\EnlivyObject;
use Enlivy\Collection;
use Enlivy\InvitationCode;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Service\Concern\HasIncludes;
use Enlivy\User;
use Enlivy\Util\RequestOptions;

/**
 * @phpstan-type ReferralFields array{
 *     q_in?: string|array<string>,
 *     q?: string,
 *     limit?: int,
 *     page?: int,
 *     include?: string|array<value-of<self::REFERRAL_INCLUDES>>,
 * }
 */
class InvitationCodeService extends AbstractService
{
    use HasIncludes;
    use HasFilters;

    protected const ?string RESOURCE_CLASS = InvitationCode::class;

    public const array AVAILABLE_INCLUDES = [
        'deleted_by_user',
    ];

    public const array REFERRAL_INCLUDES = [
        'organizations',
    ];

    public const array AVAILABLE_FILTERS = [];

    /**
     * @param array{
     *     deleted?: -1|0|1,
     *     limit?: int,
     *     page?: int,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     * } $params
     * @return Collection<InvitationCode>
     */
    public function list(array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params);
        $this->validateFilters($params);

        /** @var Collection<InvitationCode> */
        return $this->requestCollection('GET', '/invitation-codes', $params, $opts);
    }

    /**
     * @param array{
     *     code?: string|null,
     *     remaining_redeems?: int,
     *     redeem_count?: int,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     * } $params
     */
    public function create(array $params, ?RequestOptions $opts = null): InvitationCode
    {
        $this->validateIncludes($params);

        /** @var InvitationCode */
        return $this->request('POST', '/invitation-codes', $params, $opts);
    }

    /**
     * @param array{
     *     remaining_redeems: int,
     *     redeem_count?: int,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     * } $params
     */
    public function update(string $id, array $params, ?RequestOptions $opts = null): InvitationCode
    {
        $this->validateIncludes($params);

        /** @var InvitationCode */
        return $this->request('PUT', "/invitation-codes/{$this->segment($id)}", $params, $opts);
    }

    public function delete(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $this->validateIncludes($params);

        return $this->request('DELETE', "/invitation-codes/{$this->segment($id)}", $params, $opts, EnlivyObject::class);
    }

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>} $params */
    public function restore(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $this->validateIncludes($params);

        return $this->request('POST', "/invitation-codes/restore/{$this->segment($id)}", $params, $opts, EnlivyObject::class);
    }

    /**
     * @param ReferralFields $params
     * @return Collection<User>
     */
    public function referrals(array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params, self::REFERRAL_INCLUDES);
        $this->validateFilters($params, []);

        /** @var Collection<User> */
        return $this->requestCollection('GET', '/invitation-codes/referrals', $params, $opts, User::class);
    }

    /**
     * @param ReferralFields $params
     * @return Collection<User>
     */
    public function referralsForCode(string $id, array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params, self::REFERRAL_INCLUDES);
        $this->validateFilters($params, []);

        /** @var Collection<User> */
        return $this->requestCollection('GET', "/invitation-codes/{$this->segment($id)}/referrals", $params, $opts, User::class);
    }

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>} $params */
    public function retrieve(string $code, array $params = [], ?RequestOptions $opts = null): InvitationCode
    {
        $this->validateIncludes($params);
        /** @var InvitationCode */
        return $this->request('GET', "/invitation-codes/{$this->segment($code)}", $params, $opts);
    }
}
