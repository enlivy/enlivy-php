<?php

declare(strict_types=1);

namespace Shop;

use Enlivy\EnlivyClient;
use Enlivy\EnlivyPortalClient;

function billed(EnlivyClient $enlivy, EnlivyPortalClient $portal): void
{
    $enlivy->invoices->create(['status' => 'draft']); // a required field is missing
    $enlivy->invoices->create(['status' => 'sent', 'currency' => 'EUR']); // no such status
    $enlivy->invoices->create(['status' => 'draft', 'currency' => 'EUR', 'line_items' => [['quantity' => true]]]); // a quantity is a number
    $enlivy->invoices->retrieve('org_inv_1', ['include' => ['customer']]); // no such include
    $enlivy->invoices->list(['direction' => 'incoming']); // no such direction
    $enlivy->bankTransactions->list(['ids' => 'org_bank_acc_txn_1']); // one id where the API takes a list alone
    $enlivy->invoices->download('org_inv_1', ['type' => 'docx']); // no such document
    $portal->proposals->pay('org_prop_1', ['organization_user_payment_method_id' => 'org_user_pm_1']); // the kind of payment method is missing
}
