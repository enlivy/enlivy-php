# Files

Upload and manage files attached to various entities. Enlivy uses a two-step upload process for secure file handling.

## Key Concepts

### Two-Step Upload Process

1. **Initialize upload**: Request an upload URL by specifying the file extension
2. **Complete upload**: After sending the file to that URL, create its record under the `file_name` step 1 answered

This approach allows for direct-to-storage uploads without passing files through the API server.

## Uploading Files

### Step 1: Initialize Upload

```php
<?php

use Enlivy\EnlivyClient;

$client = new EnlivyClient([
    'api_key' => '1|your_token',
    'organization_id' => 'org_xxx',
]);

// Initialize upload by specifying the file extension
$upload = $client->files->create([
    'extension' => 'pdf',
]);

echo "Send the file to: {$upload->url}\n";
echo "With the method: {$upload->method}\n";   // PUT
echo "Before: {$upload->expires_at}\n";
echo "Its name until step 3: {$upload->file_name}\n";
```

There is no file record yet: step 3 creates it, from `file_name`. The next two steps use this `$upload`.

### Step 2: Upload to Presigned URL

```php
<?php

// Send the file to the link, with the type it has
$path = '/path/to/document.pdf';
$upload ??= $client->files->create(['extension' => 'pdf']); // step 1

$curl = curl_init($upload->url);
curl_setopt_array($curl, [
    CURLOPT_CUSTOMREQUEST => $upload->method,
    CURLOPT_HTTPHEADER => ['Content-Type: ' . mime_content_type($path)],
    CURLOPT_POSTFIELDS => file_get_contents($path),
    CURLOPT_RETURNTRANSFER => true,
]);
curl_exec($curl);
```

### Step 3: Complete Upload

```php
<?php

// Complete the upload with file metadata
$upload ??= $client->files->create(['extension' => 'pdf']); // step 1, sent in step 2

$file = $client->files->create([
    '_action' => 'completed',
    'source_file_name' => $upload->file_name, // The name step 1 answered
    'name' => 'Contract Document',            // The name people see
    'description' => 'Signed contract for Project X',
    'context' => 'contracts',                 // Optional: a category of your own
]);

echo "File completed: {$file->id}\n";
echo "Name: {$file->name}\n";
```

### Complete Upload Example

```php
<?php

use Enlivy\EnlivyClient;

$client = new EnlivyClient([
    'api_key' => '1|your_token',
    'organization_id' => 'org_xxx',
]);

$localFilePath = '/path/to/document.pdf';
$extension = pathinfo($localFilePath, PATHINFO_EXTENSION);

// 1. Initialize
$upload = $client->files->create([
    'extension' => $extension,
]);

// 2. Upload to presigned URL
$curl = curl_init($upload->url);
curl_setopt_array($curl, [
    CURLOPT_CUSTOMREQUEST => $upload->method,
    CURLOPT_HTTPHEADER => ['Content-Type: ' . mime_content_type($localFilePath)],
    CURLOPT_POSTFIELDS => file_get_contents($localFilePath),
    CURLOPT_RETURNTRANSFER => true,
]);
curl_exec($curl);

// 3. Complete
$file = $client->files->create([
    '_action' => 'completed',
    'source_file_name' => $upload->file_name,
    'name' => 'My Document',
    'description' => 'Description of the document',
]);

echo "Upload complete: {$file->id}\n";
```

## Upload Links for Other Records

A record that keeps a file of its own takes it the same way: ask for a link, send the file to it, then name
it by `source_file_name` on the record.

```php
<?php

$link = $client->misc->createUploadLink(['model' => 'receipt', 'extension' => 'pdf']);

$curl = curl_init($link->url);
curl_setopt_array($curl, [
    CURLOPT_CUSTOMREQUEST => $link->method,
    CURLOPT_POSTFIELDS => file_get_contents('/path/to/receipt.pdf'),
    CURLOPT_RETURNTRANSFER => true,
]);
curl_exec($curl);

$client->receipts->update('org_rct_xxx', ['source_file_name' => $link->file_name]);
```

The models are `invoice`, `receipt`, `contract`, `bank_account_statement`, `file`, `accounting_book_file`,
`accounting_opening_import`, `asset_movement`, `asset_count` and `cash_register_z_report`. A link expires at
its `expires_at`, and a file no record names is removed after a day.

## Listing Files

```php
<?php

$files = $client->files->list([
    'limit' => 50,
]);

foreach ($files as $file) {
    echo "{$file->name}\n";
    echo "  Context: {$file->context}\n";
}
```

### Find by Context

A search with `q_in` reads the context alone. It finds text inside it, so `contracts` also finds
`old-contracts`:

```php
<?php

$files = $client->files->list([
    'q' => 'contracts',
    'q_in' => ['context'],
]);
```

### Include the Uploader

A file filed under another names it by `parent_organization_files_id` (`null` when it stands alone);
there is no include for it.

```php
<?php

$files = $client->files->list([
    'include' => ['uploaded_by_user'],
]);

foreach ($files as $file) {
    $parent = $file->parent_organization_files_id ?? 'none';
    echo "{$file->name} (under {$parent}, by {$file->uploaded_by_user?->data->name})\n";
}
```

## Retrieving a File

```php
<?php

$file = $client->files->retrieve('org_file_xxx');

echo "Name: {$file->name}\n";
echo "Description: {$file->description}\n";
echo "Context: {$file->context}\n";
echo "Created: {$file->created_at}\n";
```

## Updating a File

```php
<?php

$file = $client->files->update('org_file_xxx', [
    'description' => 'Signed by both parties',
    'context' => 'contracts',
]);

echo "Updated: {$file->description}\n";
```

The name is given when the file is uploaded and is not changed afterwards.

### Time-limiting public access

A public file can carry a deadline. Within an hour after it passes, the file stops being publicly reachable: no separate call is needed to withdraw it.

```php
$client->files->update('org_file_xxx', [
    'is_public' => true,
    'public_access_expires_at' => gmdate('Y-m-d\TH:i:s\Z', strtotime('+90 days')),
]);

// Remove the deadline; the file stays public until you say otherwise
$client->files->update('org_file_xxx', ['public_access_expires_at' => null]);
```

`public_access_expires_at` must be in the future. It is refused on a file that is not public, and reads back as `null` when no deadline is set.

## Deleting a File

```php
<?php

// Soft delete
$client->files->delete('org_file_xxx');
```

## Restoring a File

```php
<?php

$client->files->restore('org_file_xxx');
```

## Filing a File Under Another

A file can be filed under another file of the organization with `parent_organization_files_id`, such as an
annex under its contract. Every record is a file that was uploaded: there is no empty folder to create.

```php
<?php

$upload = $client->files->create(['extension' => 'pdf']);
// ... send the file to $upload->url, as above ...

$annex = $client->files->create([
    '_action' => 'completed',
    'source_file_name' => $upload->file_name,
    'name' => 'Service Agreement, Annex 1',
    'parent_organization_files_id' => 'org_file_xxx', // the agreement
]);
```

The list takes no filter on it: read `parent_organization_files_id` on the files it answers.

## Supported File Extensions

The list is exact: an extension outside it is rejected at upload:

- Documents: `pdf`, `doc`, `docx`, `xls`, `xlsx`
- Images: `jpg`, `jpeg`, `png`, `gif`, `heic`, `heif`; a HEIC or HEIF photo is kept as a JPEG
- Video: `mp4`, `mov`, `webm`
- Audio: `mp3`, `m4a`
- Subtitles: `srt`, `vtt`
- Archives: `zip`
- Text: `txt`, `csv`

The upload is also checked after the bytes land: the `Content-Type` you send on the presigned PUT must match the extension you claimed. Set it from the file itself rather than hard-coding one, and note that a rejected upload is deleted rather than kept.

## Field Reference

### Initialize Upload Fields

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| `extension` | string | Yes | File extension (e.g., `pdf`, `jpg`) |

### Complete Upload Fields

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| `_action` | string | Yes | Must be `completed` |
| `source_file_name` | string | Yes | The `file_name` the first step answered |
| `name` | string | Yes | Display name for the file |
| `description` | string | No | File description |
| `parent_organization_files_id` | string | No | The file this one is filed under |
| `context` | string | No | Categorization context |

The first step answers `url`, `method`, `file_name`, `extension` and `expires_at`; the second answers the
file record.

### Update Fields

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| `description` | string | No | File description |
| `context` | string | No | Categorization context |
| `parent_organization_files_id` | string | No | The file this one is filed under, `null` for none |
| `is_public` | bool | No | Whether the file is publicly reachable |
| `public_access_expires_at` | string | No | When public access lapses; must be in the future, `null` clears it |

### Include Options

| Include | Description |
|---------|-------------|
| `organization` | Organization details |
| `uploaded_by_user` | User who uploaded it |
| `deleted_by_user` | User who deleted |
| `tag_ids` | Ids of its tags |

## Complete Example: Document Upload System

```php
<?php

use Enlivy\Enlivy;
use Enlivy\EnlivyClient;
use Enlivy\Exception\ValidationException;

Enlivy::setApiKey('1|your_token');
Enlivy::setOrganizationId('org_xxx');

$client = new EnlivyClient();

function uploadFile($client, $filePath, $name, $description = null, $parentId = null) {
    $extension = pathinfo($filePath, PATHINFO_EXTENSION);

    // Initialize upload
    $upload = $client->files->create([
        'extension' => $extension,
    ]);

    // Upload to presigned URL
    $curl = curl_init($upload->url);
    curl_setopt_array($curl, [
        CURLOPT_CUSTOMREQUEST => $upload->method,
        CURLOPT_HTTPHEADER => ['Content-Type: ' . mime_content_type($filePath)],
        CURLOPT_POSTFIELDS => file_get_contents($filePath),
        CURLOPT_RETURNTRANSFER => true,
    ]);
    curl_exec($curl);
    $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);

    if ($httpCode !== 200) {
        throw new \Exception("Upload failed with HTTP $httpCode");
    }

    // Complete upload
    $params = [
        '_action' => 'completed',
        'source_file_name' => $upload->file_name,
        'name' => $name,
    ];

    if ($description) {
        $params['description'] = $description;
    }

    if ($parentId) {
        $params['parent_organization_files_id'] = $parentId;
    }

    return $client->files->create($params);
}

try {
    // Upload the agreement
    $contract = uploadFile(
        $client,
        '/path/to/service-agreement.pdf',
        'Service Agreement - Acme Corp',
        'Annual service agreement with Acme Corporation'
    );

    echo "Uploaded: {$contract->name}\n";

    // Upload its annex, filed under it
    $annex = uploadFile($client, '/path/to/annex-1.pdf', 'Annex 1', null, $contract->id);

    // The files filed under the agreement
    foreach ($client->files->list()->autoPagingIterator() as $file) {
        if ($file->parent_organization_files_id === $contract->id) {
            echo "  - {$file->name}\n";
        }
    }

} catch (ValidationException $e) {
    echo "Validation error: {$e->getMessage()}\n";
    print_r($e->errors());
} catch (\Exception $e) {
    echo "Error: {$e->getMessage()}\n";
}
```

## Related

- [Invoices](invoices.md) - Attach files to invoices
- [Contracts](contracts.md) - Attach files to contracts
