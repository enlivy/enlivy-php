<?php

declare(strict_types=1);

namespace Enlivy\Tests\Unit;

use Enlivy\Enlivy;
use Enlivy\Exception\ApiException;
use Enlivy\Tests\Examples\Answers;
use Enlivy\Tests\Examples\Contract;
use Enlivy\Tests\Examples\Example;
use Enlivy\Tests\Examples\Recorder;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class DocumentedExamplesTest extends TestCase
{
    /** The answers that lead an example with a `catch` into it. */
    private const array REFUSALS = [401, 402, 403, 404, 409, 422, 429, 503];

    /** The operations the contract leaves out on purpose: what the path begins with, and why. */
    private const array NOT_IN_THE_CONTRACT = [
        '/discovery' => 'it describes the API, as the contract itself does',
        '/users/{id}/apps' => 'building an App is not promised yet',
        '/users/{id}/app-registration-requests' => 'building an App is not promised yet',
        '/organizations/{id}/app-installations' => 'building an App is not promised yet',
        '/organizations/{id}/app-install-requests' => 'building an App is not promised yet',
    ];

    private static Contract $contract;

    private static Answers $answers;

    public static function setUpBeforeClass(): void
    {
        $file = dirname(__DIR__) . '/Fixtures/contract.json';
        self::$contract = new Contract($file, array_keys(self::NOT_IN_THE_CONTRACT));
        self::$answers = new Answers(self::$contract, $file);
    }

    protected function tearDown(): void
    {
        Enlivy::reset();
    }

    #[DataProvider('examples')]
    public function testAnExampleRunsAndTheApiTakesItsRequests(string $code): void
    {
        $example = new Example($code);
        $recorder = new Recorder(self::$answers);
        $example->run($recorder);

        foreach ($example->catches() ? self::REFUSALS : [] as $status) {
            try {
                $recorder->refuseNext($status);
                $example->run($recorder);
            } catch (ApiException $exception) {
                self::assertSame($status, $exception->getStatusCode());
            }
        }

        if (array_diff($example->calls(), $recorder->calls()) !== []) {
            $recorder->holdNothing();
            $example->run($recorder);
        }

        $neverRead = array_diff($example->reads(), $recorder->reads());

        self::assertSame([], $recorder->unknownReads(), 'Names read of an answer that does not hold them: no such field, or an include nobody asked for');
        self::assertSame([], array_values(array_filter($neverRead, static fn(string $name): bool => !self::$answers->know($name))), 'Names that no record holds, in a branch that did not run');
        self::assertSame([], array_values(array_diff($example->calls(), $recorder->calls())), 'Calls the example shows and never makes');
        self::assertSame([], array_values(array_unique(array_merge(...array_map(self::$contract->refusals(...), $recorder->requests())))), 'What the API would refuse');
    }

    /** @return iterable<string, array{string}> */
    public static function examples(): iterable
    {
        $root = dirname(__DIR__, 2);

        foreach ([...glob("{$root}/{README,UPGRADING}.md", GLOB_BRACE), ...glob("{$root}/docs/{,*/}*.md", GLOB_BRACE)] as $file) {
            $text = (string) file_get_contents($file);
            preg_match_all('/^```php\n(.*?)^```/ms', $text, $blocks, PREG_OFFSET_CAPTURE);

            foreach ($blocks[1] as [$code, $offset]) {
                yield substr($file, strlen($root) + 1) . ':' . (substr_count($text, "\n", 0, $offset) + 1) => [$code];
            }
        }
    }
}
