<?php

declare(strict_types=1);

use Example\Checkout\Playground;

function h(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES);
}

/** A number as a person writes it: 10 is "10", "2.500" is "2.5". */
function number_text(mixed $value): string
{
    $text = (string) $value;

    return str_contains($text, '.') ? rtrim(rtrim($text, '0'), '.') : $text;
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . h(Playground::csrf()) . '">';
}
