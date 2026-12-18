<?php

declare(strict_types=1);

namespace OxidNova\MerchantSdk\Tests\Unit\Api;

use OxidNova\MerchantSdk\Tests\Support\FakePlatform;
use OxidNova\MerchantSdk\Tests\Support\Fixtures;
use OxidNova\MerchantSdk\Tests\Support\Sdk;
use PHPUnit\Framework\TestCase;

/**
 * Performance budget (provisional, sprint 08): the client adds not more than 2 ms at the 95th percentile
 * to a call. The platform of the test answers at once, so the time of a call is the time of the client:
 * request, token, answer, typed result.
 */
final class ClientOverheadTest extends TestCase
{
    private const int CALLS = 1000;
    private const float BUDGET_P95_MS = 2.0;

    public function testClientAddsNotMoreThanTwoMillisecondsToACall(): void
    {
        $platform = new FakePlatform();
        $plugins = Sdk::client($platform)->plugins();
        $durations = [];
        for ($call = 0; $call < self::CALLS; $call++) {
            $platform->willAnswer(200, Fixtures::plugin());
            $platform->requests = [];
            $start = hrtime(true);
            $plugins->get(Fixtures::PLUGIN_ID);
            $durations[] = (hrtime(true) - $start) / 1_000_000;
        }
        sort($durations);
        $p95 = $durations[(int) ceil(self::CALLS * 0.95) - 1];

        $report = sprintf('ClientOverhead: %d calls, p50 %.3f, p95 %.3f ms', self::CALLS, $durations[499], $p95);
        self::assertLessThanOrEqual(self::BUDGET_P95_MS, $p95, $report);
    }
}
