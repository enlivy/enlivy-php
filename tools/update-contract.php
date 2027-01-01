<?php

declare(strict_types=1);

/*
 * Writes tests/Fixtures/contract.json from the published API document and contract-additions.json, the fields the API
 * takes and the document leaves out.
 *
 *     composer contract                       reads https://api.enlivy.com/openapi
 *     composer contract -- openapi.json       reads a copy
 */

require dirname(__DIR__) . '/vendor/autoload.php';

$read = static fn(string $file): array => json_decode((string) file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
$writer = new Enlivy\Tools\ContractWriter();
$contract = $writer->contract($read($argv[1] ?? 'https://api.enlivy.com/openapi'), $read(__DIR__ . '/contract-additions.json'));

file_put_contents(dirname(__DIR__) . '/tests/Fixtures/contract.json', $writer->json($contract));

echo count($contract['operations']), " operations written\n";
