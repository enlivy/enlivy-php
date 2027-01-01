<?php

declare(strict_types=1);

namespace Enlivy\Service;

use Enlivy\EnlivyObject;
use Enlivy\Util\RequestOptions;

class FrontendService extends AbstractService
{
    /** @param array{locale?: string} $params */
    public function all(array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        return $this->request('GET', '/frontend', $params, $opts);
    }

    public function countries(?RequestOptions $opts = null): EnlivyObject
    {
        return $this->request('GET', '/frontend/countries', null, $opts);
    }

    public function currencies(?RequestOptions $opts = null): EnlivyObject
    {
        return $this->request('GET', '/frontend/currencies', null, $opts);
    }

    public function iso3166(string $countryCode, ?RequestOptions $opts = null): EnlivyObject
    {
        return $this->request('GET', "/frontend/iso3166/{$this->segment($countryCode)}", null, $opts);
    }

    public function sockets(?RequestOptions $opts = null): EnlivyObject
    {
        return $this->request('GET', '/frontend/sockets', null, $opts);
    }

    /**
     * The per-country information schema: which identity documents a person holds there and which organization
     * fields that country wants.
     */
    public function informationSchema(string $countryCode, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        return $this->request('GET', "/frontend/information-schema/{$this->segment($countryCode)}", $params, $opts);
    }

    /**
     * The timezone list the API accepts. Public, like the rest of the bootstrap data.
     */
    public function timezones(array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        return $this->request('GET', '/misc/timezones', $params, $opts);
    }

    /**
     * Where the support widget lives and who is asking, for a first-party surface mounting it.
     *
     * Answers nulls when no inbox is serving, which is the signal to mount nothing.
     */
    public function supportWidgetToken(array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        return $this->request('GET', '/misc/support-widget-token', $params, $opts);
    }

    /**
     * The public keys (`keys`, a JWK set) that verify the access tokens Enlivy sends an App's provider.
     * Public; cache it for a minute.
     */
    public function appProviderKeys(?RequestOptions $opts = null): EnlivyObject
    {
        return $this->request('GET', '/misc/app-provider-keys', null, $opts);
    }

    /**
     * What Enlivy does for each tax return of a country. Public; `taxFilings->coverage()` answers the same for an
     * organization, with what applies to it.
     */
    public function taxCoverage(string $countryCode, ?RequestOptions $opts = null): EnlivyObject
    {
        return $this->request('GET', "/frontend/tax-coverage/{$this->segment($countryCode)}", null, $opts, EnlivyObject::class);
    }
}
