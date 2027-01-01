<?php

declare(strict_types=1);

namespace Enlivy\Tests\Unit;

use Enlivy\Tools\FieldsWriter;
use Enlivy\Tools\RecordsWriter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** A source the tools cannot read through stops them, where it was written as an empty file. */
final class ToolSourcesTest extends TestCase
{
    /** @var array<string, string|false> */
    private array $settings = [];

    protected function tearDown(): void
    {
        foreach ($this->settings as $name => $value) {
            ini_set($name, (string) $value);
        }
    }

    #[DataProvider('writers')]
    public function testASourceThatIsNotReadThroughStopsTheWriter(string $writer): void
    {
        $contract = json_decode((string) file_get_contents(dirname(__DIR__) . '/Fixtures/contract.json'), true, flags: JSON_THROW_ON_ERROR);
        $written = $writer === FieldsWriter::class ? new FieldsWriter($contract['operations']) : new RecordsWriter($contract);
        $this->settings = ['pcre.jit' => ini_set('pcre.jit', '0'), 'pcre.backtrack_limit' => ini_set('pcre.backtrack_limit', '300')];

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('A source was not read through: Backtrack limit exhausted');

        $written->changes();
    }

    /** @return iterable<string, array{class-string}> */
    public static function writers(): iterable
    {
        yield 'fields' => [FieldsWriter::class];
        yield 'records' => [RecordsWriter::class];
    }
}
