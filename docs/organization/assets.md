# Assets

Things an organization keeps, uses or sells, by quantity: types, places, lots, the papers that move them
and counts. They need no pack and hold no money. What a lot is worth belongs to its bill or to the
register of the [books](accounting.md).

## Key Concepts

- **Asset**: a lot, one or more identical things acquired together. A laptop is a lot of one, 100 reams of
  paper a lot of 100.
- **Movement**: the paper that brings a lot in, moves it or takes it out. A lot's quantity is only what its
  papers say. A movement is never edited: another one corrects it.
- **Position**: a place or a person who holds it, never both.

A movement's `kind` is read from its two sides:

| From | To | Kind |
|------|----|------|
| none | a place or a person | acquisition |
| a place or a person | none | disposal, with its `disposal_kind` |
| a place | a person | handover |
| a person | a place | return |
| a place | a place | transfer |

## Bringing Something In

```php
<?php

use Enlivy\EnlivyClient;
use Enlivy\Enums\Asset\AssetCategories;

$client = new EnlivyClient([
    'api_key' => '1|your_token',
    'organization_id' => 'org_xxx',
]);

$type = $client->assetTypes->create([
    'name' => 'Laptop',
    'category' => AssetCategories::COMPUTER_EQUIPMENT->value,
]);

$office = $client->assetPlaces->create(['name' => 'Cluj office', 'country_code' => 'RO']);

// The lot and the receipt that brought it in, in one call
$laptop = $client->assets->create([
    'organization_asset_type_id' => $type->id,
    'moved_on' => '2027-01-12',
    'quantity' => 1,
    'to_organization_asset_place_id' => $office->id,
    'organization_invoice_line_item_id' => 'org_invli_xxx', // the bill it came on
    'serial_number' => 'C02XK0XXJGH5',
    'inventory_number' => 'IT-014',
]);
```

## Moving and Handing Over

```php
<?php

use Enlivy\Enums\Asset\AssetDisposalKinds;

$handover = $client->assetMovements->create([
    'moved_on' => '2027-01-13',
    'from_organization_asset_place_id' => 'org_assetplace_xxx',
    'to_organization_user_id' => 'org_user_xxx',
    'lines' => [
        ['organization_asset_id' => 'org_asset_xxx', 'quantity' => 1],
    ],
]);

// Keep the paper the person signed: send the file to an upload link, then name it
$link = $client->misc->createUploadLink(['model' => 'asset_movement', 'extension' => 'pdf']);
// send the file to $link->url with $link->method
$client->assetMovements->acknowledge($handover->id, ['source_file_name' => $link->file_name]);

$pdf = $client->assetMovements->download($handover->id); // the signed paper

// Take it out for good
$client->assetMovements->create([
    'moved_on' => '2028-03-01',
    'from_organization_user_id' => 'org_user_xxx',
    'disposal_kind' => AssetDisposalKinds::SCRAPPED->value,
    'lines' => [
        ['organization_asset_id' => 'org_asset_xxx', 'quantity' => 1],
    ],
]);
```

## Finding Lots

```php
<?php

$held = $client->assets->list([
    'organization_user_id' => 'org_user_xxx',
    'on' => '2027-06-30', // where everything stood that day, today when left out
]);
```

## Counts

A count holds one line for each lot of one place or one person. Approving it writes what is missing as
disposals.

```php
<?php

$count = $client->assetCounts->create([
    'organization_asset_place_id' => 'org_assetplace_xxx',
    'counted_on' => '2027-12-31',
    'lines' => [
        ['organization_asset_id' => 'org_asset_xxx', 'counted_quantity' => 1],
    ],
]);

// What the records hold, beside what was counted
$count = $client->assetCounts->retrieve($count->id, ['include' => ['lines', 'book_quantities']]);

$client->assetCounts->approve($count->id);
$client->assetCounts->shortageVat($count->id); // the VAT to adjust on missing goods
```

Something found that no record holds comes in as a new lot that names the count
(`organization_asset_count_id`), before the count is approved.

## Goods for Resale

A type of category `goods_for_resale` makes its lots goods. Sales take them out oldest first:

```php
<?php

$january = [
    'issued_at_from' => '2027-01-01',
    'issued_at_to' => '2027-01-31',
    'organization_asset_place_id' => 'org_assetplace_xxx',
];

$waiting = $client->assetMovements->pending($january); // sales whose goods no paper took out yet

do {
    $written = $client->assetMovements->createFromDocuments($january);

    foreach ($written->results as $result) {
        if ($result['status'] === 'failed') {
            echo "{$result['id']}: {$result['message']}\n"; // still waiting, such as for missing stock
        }
    }
} while ($written->remaining > 0 && $written->succeeded > 0);

// Hold what a receipt brought in at its value, in the books
$client->accountingAssets->createFromMovement([
    'organization_asset_movement_id' => 'org_assetmove_xxx',
    'values' => [
        ['organization_asset_id' => 'org_asset_xxx', 'initial_value' => '1200.00'],
    ],
]);
```

## Refusals

| Status | Code | Meaning |
|--------|------|---------|
| `409` | `asset_quantity_short` | the paper would leave less than nothing somewhere; the facts name the lot, the position and the day |
| `409` | `asset_in_use` | something still needs the record; `reason` is an `Asset\AssetInUseReasons` |
| `409` | `asset_count_surplus_is_a_new_lot` | bring the surplus in as a lot that names the count |
| `409` | `asset_count_lots_not_listed` | a lot of the position has no line on the count |

## Related

- [Accounting](accounting.md): depreciation, low-value items and the cost of goods
- [Files](files.md): the Files library
