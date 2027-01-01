<?php

declare(strict_types=1);

/*
 * Writes the fields every service method takes in its docblock, and the includes of every record in the docblock of its
 * class, from tests/Fixtures/contract.json.
 *
 *     composer fields
 */

require dirname(__DIR__) . '/vendor/autoload.php';

$contract = json_decode((string) file_get_contents(dirname(__DIR__) . '/tests/Fixtures/contract.json'), true, flags: JSON_THROW_ON_ERROR);
$changes = (new Enlivy\Tools\FieldsWriter($contract['operations']))->changes() + (new Enlivy\Tools\RecordsWriter($contract))->changes();

foreach ($changes as $file => $source) {
    file_put_contents($file, $source);
}

echo count($changes), " files written\n";
