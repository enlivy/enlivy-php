<?php

declare(strict_types=1);

namespace Enlivy\Util;

/**
 * What a name that is not there stands for: the words other libraries use first, then the names closest to it.
 *
 * @internal
 */
final class Suggestion
{
    private const int MOST = 3;

    private const array SERVICES = [
        'customer' => ['organizationUsers', 'profile'],
        'client' => ['organizationUsers', 'profile'],
        'contact' => ['organizationUsers', 'profile'],
        'supplier' => ['organizationUsers'],
        'vendor' => ['organizationUsers'],
        'subscription' => ['billingSchedules'],
        'plan' => ['billingPackages'],
        'price' => ['products', 'billingPackages'],
        'charge' => ['invoices', 'invoiceChargeLogs'],
        'refund' => ['invoices'],
        'paymentintent' => ['invoices'],
        'payment' => ['receipts', 'bankTransactions'],
        'paymentmethod' => ['userPaymentMethods', 'paymentMethods'],
        'creditnote' => ['invoices'],
        'quote' => ['proposals'],
        'estimate' => ['proposals'],
        'lead' => ['prospects'],
        'deal' => ['prospects'],
        'webhook' => ['eventDestinations'],
        'ticket' => ['helpdeskConversations'],
    ];

    private const array METHODS = [
        'all' => ['list'],
        'index' => ['list'],
        'get' => ['retrieve', 'list'],
        'find' => ['retrieve', 'list'],
        'fetch' => ['retrieve', 'list'],
        'show' => ['retrieve'],
        'store' => ['create'],
        'save' => ['create', 'update'],
        'edit' => ['update'],
        'destroy' => ['delete'],
        'remove' => ['delete'],
    ];

    /** @param list<string> $services */
    public static function ofService(string $name, array $services): string
    {
        return self::sentence(self::closest($name, $services, self::SERVICES), '');
    }

    public static function ofMethod(string $name, object $service): string
    {
        $methods = array_filter(get_class_methods($service), static fn(string $method): bool => !str_starts_with($method, '__'));

        return self::sentence(self::closest($name, array_values($methods), self::METHODS), '()');
    }

    /**
     * @param list<string> $names
     * @param array<string, list<string>> $words
     * @return list<string>
     */
    private static function closest(string $wanted, array $names, array $words): array
    {
        $word = rtrim(strtolower(str_replace('_', '', $wanted)), 's');
        $meant = array_values(array_intersect($words[$word] ?? [], $names));

        if ($meant !== []) {
            return $meant;
        }

        $distances = [];

        foreach ($names as $name) {
            $own = rtrim(strtolower($name), 's');

            if ($own === $word) {
                return [$name];
            }

            $isPart = strlen($word) > 3 && str_contains($own, $word);
            $distance = $isPart ? 0 : levenshtein($word, $own);

            if ($distance <= intdiv(strlen($word), 3)) {
                $distances[$name] = $distance;
            }
        }

        asort($distances);

        return array_slice(array_keys($distances), 0, self::MOST);
    }

    /** @param list<string> $names */
    private static function sentence(array $names, string $suffix): string
    {
        $written = array_map(static fn(string $name): string => $name . $suffix, $names);
        $last = array_pop($written);

        return match (true) {
            $last === null => '',
            $written === [] => ". Did you mean {$last}?",
            default => '. Did you mean ' . implode(', ', $written) . " or {$last}?",
        };
    }
}
