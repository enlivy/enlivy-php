<?php

declare(strict_types=1);

namespace Shop;

use Enlivy\EnlivyClient;
use Enlivy\EnlivyPortalClient;
use Enlivy\Enums\Invoice\Statuses;

/** @param list<array{product: string, quantity: int, price: string}> $cart */
function billed(EnlivyClient $enlivy, string $customerId, string $status, array $cart): string
{
    $lines = [];

    foreach ($cart as $line) {
        $lines[] = ['organization_product_id' => $line['product'], 'quantity' => $line['quantity'], 'price' => $line['price']];
    }

    $invoice = $enlivy->invoices->create([
        'organization_receiver_user_id' => $customerId,
        'status' => Statuses::from($status),
        'currency' => 'EUR',
        'payment_method' => 'bank_transfer',
        'line_items' => $lines,
        'include' => ['line_items', 'taxes'],
    ]);

    $enlivy->invoices->list(['status' => ['draft', 'pending'], 'limit' => 50, 'include' => 'line_items,taxes']);
    $enlivy->invoices->download($invoice->id, ['type' => 'pdf']);

    return $invoice->id;
}

function configured(EnlivyClient $enlivy): void
{
    $enlivy->settings->update('invoice_payment_reminder_days_before', ['value' => [3, 7]]);
    $enlivy->settings->update('invoice_payment_reminder_days_before', ['value' => null]);
    $enlivy->invoices->list(['total_from' => 100, 'total_to' => 250.5]);
    $enlivy->userApps->validate('user_1', ['manifest' => ['key' => 'notes'], 'documents' => new \stdClass()]);
    $enlivy->engagementLists->create([
        'name_lang_map' => ['en' => 'Recent'],
        'audience' => 'organization_users',
        'match' => 'all',
        'rules' => [
            ['type' => 'person', 'field' => 'created_at', 'condition' => 'within_last_days', 'value' => 30],
            ['type' => 'person', 'field' => 'country_code', 'condition' => 'in', 'value' => ['RO', 'DE']],
        ],
    ]);
}

/** @param array<string, string> $form */
function named(EnlivyClient $enlivy, array $form): void
{
    $enlivy->products->update('org_prod_1', ['name_lang_map' => ['en' => $form['name'] ?? '']]);
}

function paid(EnlivyPortalClient $portal): int
{
    return count($portal->invoices->list(['direction' => 'outbound']));
}

function received(EnlivyClient $enlivy, string $path): void
{
    $enlivy->invoices->create([
        'source' => 'external',
        'direction' => 'inbound',
        'status' => 'paid',
        'currency' => 'RON',
        'total' => 119.0,
        'file' => new \CURLFile($path, 'application/pdf'),
    ]);
}

function customerOf(EnlivyClient $enlivy, string $invoiceId): mixed
{
    $invoice = $enlivy->invoices->retrieve($invoiceId, ['include' => ['receiver_user', 'settlement']]);

    foreach ($enlivy->invoices->list()->data as $one) {
        echo $one->id;
    }

    echo $invoice->settlement?->currency === 'EUR' ? 'paid in euro' : '';

    return $invoice->receiver_user?->data;
}
