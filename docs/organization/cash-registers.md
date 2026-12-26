# Cash Registers

A shop's fiscal cash registers and the Z report each prints at the end of a day. They need no pack. Enlivy
drives no device: a person or your program records the report.

```php
<?php

use Enlivy\EnlivyClient;

$client = new EnlivyClient([
    'api_key' => '1|your_token',
    'organization_id' => 'org_xxx',
]);

$register = $client->cashRegisters->create([
    'name' => 'Front desk',
    'fiscal_serial_number' => 'DB4200012345',
    'organization_bank_account_id' => 'org_bank_acc_xxx', // a bank account of type cash
]);

$report = $client->cashRegisterZReports->create([
    'organization_cash_register_id' => $register->id,
    'number' => 217,
    'issued_at' => '2027-01-15T19:02:00Z',
    'receipt_count' => 64,
    'taxes' => [
        [
            'organization_tax_class_id' => 'org_tax_class_xxx',
            'rate' => 21,
            'taxable_amount' => '1000.00',
            'amount' => '210.00',
        ],
    ],
    'cash_total' => '410.00',
    'card_total' => '800.00',
]);

echo $report->total; // read from the taxes, never sent
```

`cash_total`, `card_total` and `other_total` add up to the total. The cash of the day enters the register's
cash account by itself.

- `lines` (a product and its quantity) say which goods were sold, so that they leave stock.
- `source_file_name` attaches the printed report, sent first to an upload link of
  `misc->createUploadLink()` with the model `cash_register_z_report`. `download()` answers it.
- The `taxes` and `lines` sent on `update()` replace the report's.
- A customer who asks for an invoice for a receipt gets one that names the Z report, so the sale is counted
  once.

A register with reports is not deleted: `409` `cash_register_in_use`.

## Related

- [Assets](assets.md): the goods a register sells
- [Accounting](accounting.md): how a Z report is posted
- [Taxes](taxes.md): its tax events
