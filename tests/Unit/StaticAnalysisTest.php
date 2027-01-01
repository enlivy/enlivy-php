<?php

declare(strict_types=1);

namespace Enlivy\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * What PHPStan tells a customer about their own code, with nothing but its level set. tests/Fixtures/StaticAnalysis holds
 * a correct file, a wrong one, and arrays built elsewhere, each marked with the level that reports it, as UPGRADING says.
 */
final class StaticAnalysisTest extends TestCase
{
    #[DataProvider('levels')]
    public function testEveryWrongCallIsReportedAndNoCorrectOne(int $level): void
    {
        $reported = $this->reported($level);

        self::assertSame([], $reported['correct.php'] ?? []);
        self::assertSame($this->linesMarked('wrong.php', 0), array_column($reported['wrong.php'] ?? [], 'line'));
        self::assertSame($this->linesMarked('unknown.php', $level), array_column($reported['unknown.php'] ?? [], 'line'));
        self::assertSame(['argument.type'], array_values(array_unique(array_column([...$reported['wrong.php'], ...$reported['unknown.php']], 'identifier'))));
    }

    /** @return iterable<string, array{int}> */
    public static function levels(): iterable
    {
        foreach (range(5, 9) as $level) {
            yield "level {$level}" => [$level];
        }
    }

    /** @return array<string, list<array{line: int, identifier: string}>> */
    private function reported(int $level): array
    {
        $root = dirname(__DIR__, 2);
        $configuration = (string) tempnam(sys_get_temp_dir(), 'phpstan');
        rename($configuration, "{$configuration}.neon");
        file_put_contents("{$configuration}.neon", json_encode([
            'parameters' => ['level' => $level, 'paths' => ["{$root}/tests/Fixtures/StaticAnalysis"], 'tmpDir' => sys_get_temp_dir() . '/enlivy-php-phpstan'],
        ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES));

        $command = [PHP_BINARY, "{$root}/vendor/bin/phpstan", 'analyse', '--configuration', "{$configuration}.neon", '--error-format=json', '--no-progress', '--memory-limit=512M'];
        exec(implode(' ', array_map(escapeshellarg(...), $command)) . ' 2>/dev/null', $output);
        unlink("{$configuration}.neon");

        $files = json_decode(implode('', $output), true, flags: JSON_THROW_ON_ERROR)['files'];

        return array_combine(array_map(basename(...), array_keys($files)), array_column($files, 'messages'));
    }

    /** @return list<int> The lines with a comment, or those whose comment is this level or a lower one */
    private function linesMarked(string $file, int $level): array
    {
        $lines = (array) file(dirname(__DIR__) . "/Fixtures/StaticAnalysis/{$file}");
        $marked = array_filter($lines, static fn(string $line): bool => preg_match('~; // (.+)$~', $line, $mark) === 1 && ($level === 0 || (int) $mark[1] <= $level));

        return array_map(static fn(int $index): int => $index + 1, array_keys($marked));
    }
}
