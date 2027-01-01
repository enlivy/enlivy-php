<?php

declare(strict_types=1);

namespace Enlivy\Tools;

/** The fields a docblock states: on a method, or on the `use` of a trait whose method leaves them to the service. */
final class StatedFields
{
    /** @var array<string, array<string, mixed>> What the services that share a method take between them */
    public array $fields = [];

    public function __construct(public readonly ServiceCall $call, public readonly bool $isOnUse, public readonly Shape $shape) {}
}
