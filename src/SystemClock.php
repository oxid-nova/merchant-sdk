<?php

declare(strict_types=1);

namespace OxidNova\MerchantSdk;

use DateTimeImmutable;
use Psr\Clock\ClockInterface;

/**
 * The time of the computer.
 */
final readonly class SystemClock implements ClockInterface
{
    public function now(): DateTimeImmutable
    {
        return new DateTimeImmutable();
    }
}
