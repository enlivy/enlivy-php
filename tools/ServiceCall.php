<?php

declare(strict_types=1);

namespace Enlivy\Tools;

use Enlivy\Collection;
use Enlivy\Service\AbstractService;

/** A public method of a service, and the operation it calls. */
final readonly class ServiceCall
{
    public string $source;

    public string $file;

    /** The array of fields, `$params` but for the bundle of an App. */
    public ?string $parameter;

    public function __construct(
        public string $name,
        public AbstractService $service,
        public \ReflectionMethod $method,
        public ?string $operation,
        public bool $takesOrganization,
        /** @var class-string|null The class of what it answers, or of each record in the list */
        public ?string $answered,
    ) {
        $this->file = (string) $method->getFileName();
        $lines = (array) file($this->file);
        $this->source = implode('', array_slice($lines, $method->getStartLine() - 1, $method->getEndLine() - $method->getStartLine() + 1));
        $arrays = array_filter($method->getParameters(), static fn(\ReflectionParameter $parameter): bool => (string) $parameter->getType() === 'array');
        $this->parameter = $arrays === [] ? null : reset($arrays)->getName();
    }

    /** A reorder answers a list too, and takes the new order alone. */
    public function isList(): bool
    {
        return str_starts_with((string) $this->operation, 'GET ') && is_a((string) $this->method->getReturnType(), Collection::class, true);
    }

    /** The constant whose values the method takes as `include`, or null when it checks none. */
    public function includes(): ?string
    {
        if (preg_match('/validateIncludes\(\$\w+(?:, (?:self|static)::(\w+))?\)/', $this->source, $checked) !== 1) {
            return null;
        }

        $constant = $checked[1] ?? 'AVAILABLE_INCLUDES';

        return constant($this->service::class . '::' . $constant) === [] ? null : $constant;
    }

    /** The API serves the includes of every record it answers, also where its document names none. */
    public function answersItsRecord(): bool
    {
        $record = (new \ReflectionClassConstant($this->service, 'RESOURCE_CLASS'))->getValue();

        return in_array((string) $this->method->getReturnType(), [Collection::class, $record], true);
    }

    /** The `@template` a shared method leaves its fields to, which each service states on its `@use`. */
    public function template(): ?string
    {
        preg_match('/@param (T\w*) \$' . $this->parameter . '\b/', (string) $this->method->getDocComment(), $stated);

        return $stated[1] ?? null;
    }
}
