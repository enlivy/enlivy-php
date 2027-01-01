<?php

declare(strict_types=1);

namespace Enlivy\Tests\Unit;

use Enlivy\Collection;
use Enlivy\Exception\InvalidArgumentException;
use Enlivy\Service\Organization\Invoice\InvoiceService;
use Enlivy\Tools\CallRecorder;
use Enlivy\Tools\FieldsWriter;
use Enlivy\Tools\ServiceCall;
use PHPUnit\Framework\TestCase;

/** Holds the fields each method states, and the filters each list takes, to what the API takes. The contract says which methods are held to what. */
final class CallFieldsTest extends TestCase
{
    /** What the library reads itself. */
    private const array OF_THE_LIBRARY = ['organization_id', 'include'];

    /** What every list that is sorted takes, though the contract names the direction alone. */
    private const array OF_A_SORTED_LIST = ['limit', 'page', 'order_by'];

    /** The pages and the accounts a person signs in with: a browser opens them, or a person makes the key, the client or the token. */
    private const string WITHOUT_A_METHOD = '~ /(oauth/(authorize|par|clients|app-connections)|authentication/tokens|(organizations/\{organization\}/)?users/\{\w+\}/api-tokens)(/|$)~';

    /** @var array<string, array{query?: array<string, array<string, mixed>>, body?: array<string, array<string, mixed>>, answers?: string|array<string, mixed>, is_list?: true}> */
    private static array $operations;

    private static FieldsWriter $writer;

    /** @var list<ServiceCall> */
    private static array $calls;

    public static function setUpBeforeClass(): void
    {
        $contract = (string) file_get_contents(dirname(__DIR__) . '/Fixtures/contract.json');
        self::$operations = json_decode($contract, true, flags: JSON_THROW_ON_ERROR)['operations'];
        self::$writer = new FieldsWriter(self::$operations);
        self::$calls = (new CallRecorder(array_keys(self::$operations)))->calls();
    }

    public function testEveryDocblockIsAsTheToolWritesIt(): void
    {
        self::assertSame([], array_keys(self::$writer->changes()), 'Run composer fields');
    }

    public function testEveryMethodStatesTheFieldsOfItsOperation(): void
    {
        $wrong = [];
        $shared = [];

        foreach (self::$calls as $call) {
            $shared[$this->sharedBy($call)][] = $this->taken($call);
        }

        foreach (self::$calls as $call) {
            $taken = $this->taken($call);
            $stated = $this->stated($call);
            $ofAll = array_merge(...$shared[$this->sharedBy($call)]);
            $known = [...array_keys($ofAll), ...self::OF_THE_LIBRARY, ...($this->isSorted($call) ? self::OF_A_SORTED_LIST : [])];
            $required = array_keys(array_filter($taken, static fn(array $field): bool => $field['required'] ?? false));
            $differences = [
                'states no' => array_diff(array_keys($taken), array_keys($stated)),
                'states, and the API does not take,' => $call->operation === null ? [] : array_diff(array_keys($stated), $known),
                'does not require' => array_diff($required, array_keys(array_filter(array_column($stated, 'required', 'name')))),
                'states another type of' => array_keys(array_filter($taken, fn(array $field, string $name): bool => isset($stated[$name]) && !$this->isOfType($stated[$name]['type'], $field), ARRAY_FILTER_USE_BOTH)),
            ];

            foreach (array_filter($differences) as $difference => $names) {
                $wrong[] = "{$call->name} {$difference} " . implode(', ', $names);
            }
        }

        self::assertSame([], $wrong);
        self::assertGreaterThan(800, count(array_filter(self::$calls, fn(ServiceCall $call): bool => $this->taken($call) !== [])));
    }

    /** One value where the API takes a list alone is refused. */
    public function testAFilterTakesOneValueOnlyWhereTheApiDoes(): void
    {
        $wrong = [];
        $lists = ['one' => 0, 'several' => 0];

        foreach (self::$calls as $call) {
            $stated = $this->stated($call);
            $taken = array_diff_key($this->taken($call), ['include' => true]);

            foreach (array_filter($taken, static fn(array $field): bool => $field['type'] === 'array') as $name => $field) {
                $takesOne = $field['one'] ?? false;
                $lists[$takesOne ? 'one' : 'several']++;

                if (preg_match('/^(array[<{]|list<|\w+Fields\b)/', trim($stated[$name]['type'])) === (int) $takesOne) {
                    $wrong[] = "{$call->name} {$name}";
                }
            }
        }

        self::assertSame([], $wrong);
        self::assertGreaterThan(100, min($lists));
    }

    /** A call that must hold a field cannot be made without its fields, and one that asks for something reads without them. */
    public function testTheFieldsHaveADefaultWhereTheApiRequiresNone(): void
    {
        $wrong = [];

        foreach (self::$calls as $call) {
            $parameters = array_filter($call->method->getParameters(), static fn(\ReflectionParameter $parameter): bool => $parameter->getName() === $call->parameter);
            $isOptional = $parameters !== [] && reset($parameters)->isOptional();
            $isRequired = array_filter($this->taken($call), static fn(array $field): bool => $field['required'] ?? false) !== [];
            $reads = str_starts_with((string) $call->operation, 'GET ') && $parameters !== [];

            if ($isRequired && $isOptional) {
                $wrong[] = "{$call->name} has a default and the API requires a field";
            }

            if (!$isRequired && !$isOptional && $reads) {
                $wrong[] = "{$call->name} has no default and the API requires no field";
            }
        }

        self::assertSame([], $wrong);
    }

    public function testEveryListTakesTheFiltersOfTheApiAndNoOther(): void
    {
        $wrong = [];
        $lists = array_filter(self::$calls, $this->takesFilters(...));

        foreach ($lists as $call) {
            $names = array_keys(self::$operations[$call->operation ?? '']['query'] ?? []);
            $others = array_diff(['not_a_filter', ...$this->filtersNamedBy($call)], $names, InvoiceService::GLOBAL_FILTERS);

            foreach (array_diff($names, ['include', 'include_meta']) as $name) {
                if (!$this->isAccepted($call, $name)) {
                    $wrong[] = "{$call->name} refuses {$name}";
                }
            }

            foreach ($others as $name) {
                if ($this->isAccepted($call, $name)) {
                    $wrong[] = "{$call->name} takes {$name}";
                }
            }
        }

        self::assertSame([], $wrong);
        self::assertGreaterThan(200, count($lists));
    }

    /** The contract says which methods take `include`, and which names each of them takes. */
    public function testEveryMethodTakesTheIncludesOfItsOperationAndNoOther(): void
    {
        $wrong = [];
        $calls = array_filter(self::$calls, fn(ServiceCall $call): bool => $call->parameter !== null && isset($this->taken($call)['include']));

        foreach ($calls as $call) {
            $names = $this->taken($call)['include']['items']['enum'];
            $others = array_diff(['not_an_include', ...$this->includesNamedBy($call)], $names);

            foreach ([...$names, ...$others] as $name) {
                $isTaken = in_array($name, $names, true);

                if ($this->isAccepted($call, 'include', $name) !== $isTaken) {
                    $wrong[] = "{$call->name} " . ($isTaken ? 'refuses' : 'takes') . " {$name}";
                }
            }
        }

        self::assertSame([], $wrong);
        self::assertGreaterThan(600, count($calls));
    }

    /** One that states includes and is not in the contract with them refuses an unknown one all the same. */
    public function testAMethodThatStatesIncludesRefusesAnUnknownOne(): void
    {
        $calls = array_filter(self::$calls, fn(ServiceCall $call): bool => isset($this->stated($call)['include']));
        $taking = array_filter($calls, fn(ServiceCall $call): bool => $this->isAccepted($call, 'include', 'not_an_include'));

        self::assertSame([], array_column($taking, 'name'));
    }

    /** What no method calls, by why. */
    public function testEveryOperationOfTheContractHasAMethod(): void
    {
        $called = array_filter(array_column(self::$calls, 'operation'));
        $without = array_diff(array_keys(self::$operations), $called);

        self::assertSame([], array_values(preg_grep(self::WITHOUT_A_METHOD, $without, PREG_GREP_INVERT)));
        self::assertCount(26, $without);
    }

    /** The contract says so: it answers a list of records, or pages. What the library reads as a list is one too. */
    private function takesFilters(ServiceCall $call): bool
    {
        $operation = self::$operations[$call->operation ?? ''] ?? [];
        $ofRecords = isset($operation['is_list']) && is_string($operation['answers']);
        $isStatedAsOne = (string) $call->method->getReturnType() === Collection::class;

        return str_starts_with((string) $call->operation, 'GET ') && ($ofRecords || isset($operation['query']['page']) || $isStatedAsOne);
    }

    private function isSorted(ServiceCall $call): bool
    {
        return str_starts_with((string) $call->operation, 'GET ') && isset(self::$operations[$call->operation]['query']['order']);
    }

    /** @return list<string> Every filter its service names, for this method or for another */
    private function filtersNamedBy(ServiceCall $call): array
    {
        $constants = (new \ReflectionClass($call->service))->getConstants();
        $named = array_filter($constants, static fn(string $name): bool => str_contains($name, 'FILTERS') && $name !== 'GLOBAL_FILTERS', ARRAY_FILTER_USE_KEY);

        return array_values(array_unique(array_merge(...array_values($named))));
    }

    /** @return list<string> Every include its service names, for this method or for another */
    private function includesNamedBy(ServiceCall $call): array
    {
        $constants = (new \ReflectionClass($call->service))->getConstants();
        $named = array_filter($constants, static fn(string $name): bool => str_ends_with($name, 'INCLUDES'), ARRAY_FILTER_USE_KEY);

        return array_values(array_unique(array_merge(...array_values($named))));
    }

    /** @return array<string, array<string, mixed>> */
    private function taken(ServiceCall $call): array
    {
        $operation = self::$operations[$call->operation ?? ''] ?? [];

        return ($operation['query'] ?? []) + ($operation['body'] ?? []);
    }

    /** Services that share a method state between them what it takes, unless each states its own on its `@use`. */
    private function sharedBy(ServiceCall $call): string
    {
        $isShared = $call->template() === null && str_contains($call->file, '/Concern/');

        return $isShared ? "{$call->file} {$call->method->getName()}" : $call->name;
    }

    /** @return array<string, array{name: string, required: bool, type: string}> */
    private function stated(ServiceCall $call): array
    {
        if ($call->parameter === null) {
            return [];
        }

        $source = (string) file_get_contents((string) (new \ReflectionClass($call->service))->getFileName());
        $trait = basename($call->file, '.php');
        $docblock = $call->template() === null ? (string) $call->method->getDocComment() : $source;
        $pattern = $call->template() === null ? '/@param (?<type>[^$]*) \$' . $call->parameter . '\b/' : "/@use {$trait}<(?:[A-Z]\\w+, )?(?<type>[^;]*)>/";

        if (preg_match($pattern, $docblock, $found) !== 1) {
            return [];
        }

        $isNamed = preg_match('/^\w+Fields$/', $found['type']) === 1;

        return $this->fieldsIn($isNamed ? substr($source, (int) strpos($source, "@phpstan-type {$found['type']} ")) : $found['type']);
    }

    /** @return array<string, array{name: string, required: bool, type: string}> The fields the first shape of the text holds itself */
    private function fieldsIn(string $text): array
    {
        $fields = [];
        $depth = 0;
        $name = null;

        preg_match_all('/[{}]|(?<name>[a-z_]\w*)(?<optional>\??): |(?<type>[^{}]+?(?=[{}]|\b[a-z_]\w*\??: ))/i', $text, $parts, PREG_SET_ORDER | PREG_UNMATCHED_AS_NULL);

        foreach ($parts as $part) {
            $depth += ['{' => 1, '}' => -1][$part[0]] ?? 0;

            if ($depth === 0 && $part[0] === '}') {
                break;
            }

            if ($depth === 1 && $part['name'] !== null) {
                $name = $part['name'];
                $fields[$name] = ['name' => $name, 'required' => $part['optional'] === '', 'type' => ''];
            } elseif ($name !== null && $depth > 0) {
                $fields[$name]['type'] .= $part[0];
            }
        }

        return $fields;
    }

    /** @param array<string, mixed> $field */
    private function isOfType(string $stated, array $field): bool
    {
        $ofText = '(string|value-of<|\'|\\\\Enlivy\\\\Enums)';

        return preg_match('~' . match (true) {
            str_contains($stated, 'mixed') => '',
            $field['type'] === 'integer' => '^-?(int|\d)\b',
            $field['type'] === 'number' => '^(int|float|\d)',
            $field['type'] === 'boolean' => '^bool',
            $field['type'] === 'array', $field['type'] === 'object' => '(array[<{]|list<|Fields\b)',
            $field['type'] === 'file' => 'CURLFile',
            $field['type'] === 'string' => "^{$ofText}",
            default => '',
        } . '~', trim($stated)) === 1;
    }

    private function isAccepted(ServiceCall $call, string $field, string $value = 'x'): bool
    {
        $arguments = array_map(
            static fn(\ReflectionParameter $parameter): mixed => $parameter->getName() === $call->parameter ? [$field => $value] : 'x1',
            array_filter($call->method->getParameters(), static fn(\ReflectionParameter $parameter): bool => $parameter->getName() !== 'opts'),
        );

        try {
            $call->method->invokeArgs($call->service, $arguments);
        } catch (InvalidArgumentException) {
            return false;
        }

        return true;
    }
}
