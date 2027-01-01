<?php

declare(strict_types=1);

namespace Enlivy\Tests\Unit;

use Enlivy\Enlivy;
use PHPUnit\Framework\TestCase;

final class ReleaseTest extends TestCase
{
    public function testTheVersionIsTheNewestOneOfTheChangelog(): void
    {
        preg_match('/^## \[(\d+\.\d+\.\d+)\]/m', (string) file_get_contents(dirname(__DIR__, 2) . '/CHANGELOG.md'), $newest);

        self::assertSame(Enlivy::VERSION, $newest[1] ?? null);
    }
}
