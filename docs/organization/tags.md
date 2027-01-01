# Tags

A tag is a record of your organization. Invoices, receipts, contacts, products, projects, tasks, bank accounts and other
records carry it, each by the same two calls, `addTag()` and `removeTag()`.

**Pass the tag's `id`.** A tag that was never created is a `404`: `addTag()` does not create one from a name.

## Finding or Creating a Tag

```php
<?php

use Enlivy\EnlivyClient;

$client = new EnlivyClient([
    'api_key' => '1|your_token',
    'organization_id' => 'org_xxx',
]);

$vip = null;
foreach ($client->tags->list(['limit' => 50])->autoPagingIterator() as $tag) {
    if ($tag->alias === 'vip') {
        $vip = $tag;
        break;
    }
}

$vip ??= $client->tags->create([
    'alias' => 'vip', // its name: lowercase letters, digits and underscores, starting with a letter
    'description' => 'Key customers',
    'rgba_color_code' => '46,204,113,1.0',
]);
```

An `alias` is unique in the organization, tags in the trash included: a second one is a `422`.

## Tagging a Record

Adding a tag the record has, or removing one it does not have, is a `422`. Read `tag_ids` first, and the code can run twice:

```php
<?php

$customer = $client->organizationUsers->retrieve('org_user_xxx', ['include' => ['tag_ids']]);

if (!in_array('org_tag_vip', $customer->tag_ids ?? [], true)) {
    $client->organizationUsers->addTag($customer->id, 'org_tag_vip');
}
```

## Listing by Tag

```php
<?php

$invoices = $client->invoices->list(['tag_ids' => 'org_tag_xxx,org_tag_yyy']);
```
