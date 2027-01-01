<?php

declare(strict_types=1);

namespace Enlivy\Tests\Examples;

use Enlivy\EnlivyClient;
use Enlivy\EnlivyPortalClient;

/**
 * A PHP example of the guides, run as it is written. It is given a `$client` and a `$portal`, and each client it makes
 * sends to the recorder.
 */
final class Example
{
    /** `$client->invoices->create(`, whole or from the property of a class. */
    private const string CALL = '/((?:\$this->|\$)(client|portal|enlivy)\s*->\s*(\w+))\s*->\s*(\w+)\(/';

    /** @var list<\PhpToken> */
    private array $tokens;

    public function __construct(string $code)
    {
        $code = (string) preg_replace('/^(<\?php|declare\(.+|namespace .+)$/m', '', $code);
        // A variable an example only describes, `/** @var array{status: string} $form */`, holds what it says
        $code = (string) preg_replace_callback(
            '~^/\*\* @var (?<list>list<)?array\{(?<shape>[^}]+)\}>? (?<name>\$\w+) \*/$~m',
            static fn(array $var): string => "{$var['name']} = " . var_export(self::described($var['shape'], $var['list'] !== ''), true) . ';',
            $code,
        );
        $this->tokens = \PhpToken::tokenize("<?php {$code}");
    }

    /** @return array<int|string, mixed> */
    private static function described(string $shape, bool $isList): array
    {
        $row = [];

        foreach (explode(', ', $shape) as $entry) {
            [$key, $type] = explode(': ', $entry);
            $row[$key] = $type === 'int' ? 1 : ['status' => 'pending', 'currency' => 'EUR'][$key] ?? 'id_xxx';
        }

        return $isList ? [$row] : $row;
    }

    public function run(Recorder $recorder): void
    {
        $namespace = StandIns::prepare($recorder);
        $code = $this->code($namespace);
        $client = new EnlivyClient(['api_key' => '1|xxx', 'organization_id' => 'org_xxx', 'http_client' => $recorder]);
        $portal = new EnlivyPortalClient(['portal_token' => 'xxx', 'organization_id' => 'org_xxx', 'http_client' => $recorder]);
        set_error_handler(static fn(int $level, string $message, string $file, int $line) => throw new \ErrorException("{$message} on line {$line}", 0, $level, $file, $line));
        ob_start();

        try {
            (static function (EnlivyClient $client, EnlivyPortalClient $portal, string $code): void {
                eval($code);
            })($client, $portal, $code);
            self::runByTheFramework($namespace, $client);
        } finally {
            ob_end_clean();
            restore_error_handler();
        }
    }

    public function catches(): bool
    {
        return array_filter($this->tokens, static fn(\PhpToken $token): bool => $token->is(T_CATCH)) !== [];
    }

    /** @return list<string> The methods of the services it calls, run or not */
    public function calls(): array
    {
        $code = implode('', array_map(static fn(\PhpToken $token): string => $token->is([T_COMMENT, T_DOC_COMMENT]) ? '' : $token->text, $this->tokens));
        preg_match_all(self::CALL, $code, $calls, PREG_SET_ORDER);
        $client = new EnlivyClient(['api_key' => '1|xxx']);
        $portal = new EnlivyPortalClient(['portal_token' => 'xxx']);

        return array_map(static fn(array $call): string => ($call[2] === 'portal' ? $portal : $client)->{$call[3]}::class . "::{$call[4]}", $calls);
    }

    /** @return list<string> The names it reads of something, run or not */
    public function reads(): array
    {
        return (new Reads($this->code('')))->names();
    }

    /** `exit` ends the example alone, and `new EnlivyClient(...)` is given the recorder. */
    private function code(string $namespace): string
    {
        $code = "namespace {$namespace};";
        $isMade = false;

        foreach (array_slice($this->tokens, 1) as $index => $token) {
            $isClient = $token->is(T_NEW) && preg_match('/^(\\\\?Enlivy\\\\)?Enlivy(Portal)?Client$/', $this->tokens[$index + 3]->text) === 1;
            $isOpened = $isMade && $token->text === '(';
            $code .= match (true) {
                $token->is(T_EXIT) => 'return',
                $isClient => '\Enlivy\Tests\Examples\StandIns::made(',
                $isOpened => '::class, ',
                default => $token->text,
            };
            $isMade = $isClient || ($isMade && !$isOpened);
        }

        return (string) preg_replace(self::CALL, '\\' . StandIns::class . '::calling($1, \'$4\')->$4(', (new Reads($code))->code());
    }

    /** A controller and a provider are run by their framework: each public method of theirs. */
    private static function runByTheFramework(string $namespace, EnlivyClient $client): void
    {
        foreach (get_declared_classes() as $class) {
            if (!str_starts_with($class, "{$namespace}\\") || !is_subclass_of($class, Framework::class)) {
                continue;
            }

            $controller = new $class($client);

            foreach ((new \ReflectionClass($class))->getMethods(\ReflectionMethod::IS_PUBLIC) as $method) {
                if ($method->class === $class && !$method->isConstructor()) {
                    $method->invoke($controller);
                }
            }
        }
    }
}
