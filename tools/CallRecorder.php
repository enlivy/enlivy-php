<?php

declare(strict_types=1);

namespace Enlivy\Tools;

use Enlivy\ApiResponse;
use Enlivy\Collection;
use Enlivy\EnlivyClient;
use Enlivy\EnlivyPortalClient;
use Enlivy\HttpClient\HttpClientInterface;
use Enlivy\HttpClient\HttpRequest;
use Enlivy\Service\AbstractService;
use Enlivy\Util\RequestOptions;

/** Finds the operation behind every public service method by calling it: the request is kept, never sent. */
final class CallRecorder implements HttpClientInterface
{
    private const string OTHER_ORGANIZATION = 'org_other';

    private ?HttpRequest $request = null;

    private mixed $answer = null;

    /** @var array<string, string> The name of each operation by its pattern, the one with the fewest placeholders first */
    private array $operations = [];

    /** @param list<string> $operations */
    public function __construct(array $operations)
    {
        usort($operations, static fn(string $one, string $other): int => substr_count($one, '{') <=> substr_count($other, '{'));

        foreach ($operations as $operation) {
            $this->operations['~^' . preg_replace('~\\\\{[^}]+\\\\}~', '[^/]+', preg_quote($operation, '~')) . '$~'] = $operation;
        }
    }

    /** @return list<ServiceCall> */
    public function calls(): array
    {
        $settings = ['organization_id' => 'org_own', 'http_client' => $this];

        return [
            ...$this->callsOf('client', new EnlivyClient(['api_key' => '1|recorded', ...$settings])),
            ...$this->callsOf('portal', new EnlivyPortalClient(['portal_token' => 'recorded', ...$settings])),
        ];
    }

    public function send(HttpRequest $request): ApiResponse
    {
        $this->request = $request;

        return ApiResponse::fromRaw(200, [], '{"data":[{"id":"x1"}]}');
    }

    /** @return list<ServiceCall> */
    private function callsOf(string $client, EnlivyClient|EnlivyPortalClient $holder): array
    {
        preg_match_all('/@property(?:-read)?\s+\S+\s+\$(\w+)/', (string) (new \ReflectionClass($holder))->getDocComment(), $names);
        $calls = [];

        foreach ($names[1] as $name) {
            $service = $holder->{$name};

            foreach ((new \ReflectionClass($service))->getMethods(\ReflectionMethod::IS_PUBLIC) as $method) {
                if (!str_starts_with($method->getName(), '__') && !$method->isStatic()) {
                    $calls[] = $this->call("{$client}->{$name}", $service, $method);
                }
            }
        }

        return $calls;
    }

    private function call(string $name, AbstractService $service, \ReflectionMethod $method): ServiceCall
    {
        $request = $this->requested($service, $method, []);
        $answered = $this->answer instanceof Collection ? $this->answer->first() : $this->answer;
        $ofAnother = $this->requested($service, $method, ['organization_id' => self::OTHER_ORGANIZATION]);

        return new ServiceCall(
            "{$name}->{$method->getName()}",
            $service,
            $method,
            $this->operation($request),
            str_contains((string) parse_url($ofAnother->url, PHP_URL_PATH), self::OTHER_ORGANIZATION),
            is_object($answered) ? $answered::class : null,
        );
    }

    /** @param array<string, mixed> $params */
    private function requested(AbstractService $service, \ReflectionMethod $method, array $params): HttpRequest
    {
        $this->request = null;
        $arguments = [];

        foreach ($method->getParameters() as $parameter) {
            $type = (string) $parameter->getType();

            if (!str_contains($type, RequestOptions::class)) {
                $arguments[] = match (ltrim($type, '?')) {
                    'array' => $params,
                    'int' => 1,
                    'bool' => true,
                    default => 'x1',
                };
            }
        }

        $this->answer = $method->invokeArgs($service, $arguments);

        return $this->request ?? throw new \LogicException("{$method->class}::{$method->getName()}() sent nothing");
    }

    private function operation(HttpRequest $request): ?string
    {
        $called = "{$request->method} " . parse_url($request->url, PHP_URL_PATH);

        foreach ($this->operations as $pattern => $operation) {
            if (preg_match($pattern, $called) === 1) {
                return $operation;
            }
        }

        return null;
    }
}
