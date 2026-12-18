<?php

declare(strict_types=1);

namespace OxidNova\MerchantSdk\Tests\Support;

use DateTimeImmutable;
use Psr\Clock\ClockInterface;

/**
 * A clock that the test moves.
 */
final class TestClock implements ClockInterface
{
    private DateTimeImmutable $now;

    public function __construct()
    {
        $this->now = new DateTimeImmutable('2026-12-18T10:00:00+00:00');
    }

    public function now(): DateTimeImmutable
    {
        return $this->now;
    }

    public function pass(int $seconds): void
    {
        $this->now = $this->now->modify('+' . $seconds . ' seconds');
    }
}
