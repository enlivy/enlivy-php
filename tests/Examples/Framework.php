<?php

declare(strict_types=1);

namespace Enlivy\Tests\Examples;

/** Any class of a web framework: it answers itself, and runs each function it is given. */
class Framework
{
    public function __call(string $name, array $given): mixed
    {
        return match ($name) {
            'getContent' => StandIns::file_get_contents('php://input'),
            'all' => StandIns::getallheaders(),
            'rowCount' => 1,
            default => self::__callStatic($name, $given),
        };
    }

    public static function __callStatic(string $name, array $given): self
    {
        foreach ($given as $value) {
            if ($value instanceof \Closure) {
                $value(...array_fill(0, (new \ReflectionFunction($value))->getNumberOfParameters(), new self()));
            }
        }

        return new self();
    }

    public function __get(string $name): self
    {
        return new self();
    }
}
