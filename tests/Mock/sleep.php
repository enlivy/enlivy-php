<?php

declare(strict_types=1);

namespace Enlivy;

use Enlivy\Tests\Mock\Sleeps;

/** The requestor's waits are recorded instead of slept. */
function usleep(int $microseconds): void
{
    Sleeps::$seconds[] = $microseconds / 1_000_000;
}
