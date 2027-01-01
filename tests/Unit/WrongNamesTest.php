<?php

declare(strict_types=1);

namespace Enlivy\Tests\Unit;

use Enlivy\EnlivyClient;
use Enlivy\EnlivyPortalClient;
use Enlivy\Tests\Mock\UnreachableHttpClient;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class WrongNamesTest extends TestCase
{
    /** What the organization's client means by each, and the customer portal's. */
    private const array WORDS = [
        'customer' => ['organizationUsers', 'profile'],
        'client' => ['organizationUsers', 'profile'],
        'contact' => ['organizationUsers', 'profile'],
        'supplier' => ['organizationUsers', ''],
        'vendor' => ['organizationUsers', ''],
        'subscription' => ['billingSchedules', 'billingSchedules'],
        'plan' => ['billingPackages', 'billingPackages'],
        'price' => ['products or billingPackages', 'billingPackages'],
        'charge' => ['invoices or invoiceChargeLogs', 'invoices'],
        'refund' => ['invoices', 'invoices'],
        'paymentintent' => ['invoices', 'invoices'],
        'payment' => ['receipts or bankTransactions', 'receipts'],
        'paymentmethod' => ['userPaymentMethods', 'paymentMethods'],
        'creditnote' => ['invoices', 'invoices'],
        'quote' => ['proposals', 'proposals'],
        'estimate' => ['proposals', 'proposals'],
        'lead' => ['prospects', 'prospects'],
        'deal' => ['prospects', 'prospects'],
        'webhook' => ['eventDestinations', ''],
        'ticket' => ['helpdeskConversations', 'helpdeskConversations'],
    ];

    private EnlivyClient $client;

    protected function setUp(): void
    {
        $this->client = new EnlivyClient(['api_key' => '1|test_token', 'organization_id' => 'org_1', 'http_client' => new UnreachableHttpClient()]);
    }

    #[DataProvider('services')]
    public function testAnUnknownServiceNamesTheOneThatIsMeant(string $name, string $meant): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage("Unknown service: {$name}. Did you mean {$meant}?");

        $this->client->{$name};
    }

    /** @return iterable<string, array{string, string}> */
    public static function services(): iterable
    {
        foreach ([
            'customers' => 'organizationUsers',
            'client' => 'organizationUsers',
            'subscriptions' => 'billingSchedules',
            'plans' => 'billingPackages',
            'prices' => 'products or billingPackages',
            'charges' => 'invoices or invoiceChargeLogs',
            'payments' => 'receipts or bankTransactions',
            'payment_methods' => 'userPaymentMethods',
            'invoice' => 'invoices',
            'invocies' => 'invoices',
            'transactions' => 'bankTransactions or bankTransactionCostTypes',
        ] as $name => $meant) {
            yield $name => [$name, $meant];
        }
    }

    /** The words people use first. A word that names no service of the client any more helps nobody. */
    public function testEveryWordOfAnotherLibraryNamesTheServiceOfOurs(): void
    {
        $portal = new EnlivyPortalClient(['portal_token' => 'token', 'organization_id' => 'org_1', 'http_client' => new UnreachableHttpClient()]);
        $meant = [];

        foreach (self::WORDS as $word => $services) {
            $meant[$word] = [$this->meantBy($this->client, $word), $this->meantBy($portal, $word)];
        }

        self::assertSame(self::WORDS, $meant);
    }

    private function meantBy(EnlivyClient|EnlivyPortalClient $client, string $word): string
    {
        try {
            $client->{$word};
        } catch (\InvalidArgumentException $exception) {
            return substr((string) strstr($exception->getMessage(), 'mean '), 5, -1);
        }

        return $word;
    }

    public function testThePortalNamesItsOwnServices(): void
    {
        $portal = new EnlivyPortalClient(['portal_token' => 'token', 'organization_id' => 'org_1', 'http_client' => new UnreachableHttpClient()]);

        $this->expectExceptionMessage('Unknown service: paymentMethod. Did you mean paymentMethods?');

        $portal->paymentMethod;
    }

    public function testANameCloseToNoneIsSaidToBeUnknownAlone(): void
    {
        $this->expectExceptionObject(new \InvalidArgumentException('Unknown service: zebras'));

        $this->client->zebras;
    }

    #[DataProvider('methods')]
    public function testAMethodOfAnotherLibraryNamesOurs(string $method, string $help): void
    {
        $this->expectException(\Error::class);
        $this->expectExceptionMessage("InvoiceService::{$method}(){$help}");

        $this->client->invoices->{$method}('org_inv_1');
    }

    /** @return iterable<string, array{string, string}> */
    public static function methods(): iterable
    {
        yield 'index' => ['index', '. Did you mean list()?'];
        yield 'find' => ['find', '. Did you mean retrieve() or list()?'];
        yield 'fetch' => ['fetch', '. Did you mean retrieve() or list()?'];
        yield 'show' => ['show', '. Did you mean retrieve()?'];
        yield 'store' => ['store', '. Did you mean create()?'];
        yield 'save' => ['save', '. Did you mean create() or update()?'];
        yield 'edit' => ['edit', '. Did you mean update()?'];
        yield 'destroy' => ['destroy', '. Did you mean delete()?'];
        yield 'remove' => ['remove', '. Did you mean delete()?'];
        yield 'all' => ['all', '. Did you mean list()?'];
        yield 'get' => ['get', '. Did you mean retrieve() or list()?'];
        yield 'a slip' => ['retreive', '. Did you mean retrieve()?'];
        yield 'a method of the library itself' => ['request', ''];
    }

    public function testAServiceWithoutSuchAMethodIsNotSaidToHaveIt(): void
    {
        $this->expectExceptionMessage('::get(). Did you mean list()?');

        $this->client->trashedItems->get();
    }
}
