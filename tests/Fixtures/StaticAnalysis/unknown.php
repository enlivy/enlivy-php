<?php

declare(strict_types=1);

namespace Shop;

use Enlivy\EnlivyClient;

/**
 * @param array<string, string> $form
 * @param array<string, int> $numbers
 * @param array<string, mixed> $row
 * @param array<int, array<string, mixed>> $lines
 */
function billed(EnlivyClient $enlivy, array $form, array $numbers, array $row, array $lines, string $status): void
{
    $enlivy->invoices->create($form); // 5
    $enlivy->invoices->create($numbers); // 5
    $enlivy->invoices->update('org_inv_1', $form); // 5
    $enlivy->invoices->list($form); // 5
    $enlivy->invoices->create($row); // 7
    $enlivy->invoices->create(['status' => 'draft', 'currency' => 'EUR', ...$row]); // 7
    $enlivy->invoices->create(['status' => $status, 'currency' => 'EUR']); // 7
    $enlivy->invoices->list(['status' => $status]); // 7
    $enlivy->invoices->create(['status' => 'draft', 'currency' => 'EUR', 'line_items' => $lines]); // 9
    $enlivy->invoices->update('org_inv_1', $row); // 9
}
