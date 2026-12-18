<?php

declare(strict_types=1);

namespace OxidNova\MerchantSdk\Tests\Unit\Api;

use OxidNova\MerchantSdk\Tests\Support\Contract;
use OxidNova\MerchantSdk\Tests\Support\FakePlatform;
use OxidNova\MerchantSdk\Tests\Support\Sdk;
use PHPUnit\Framework\TestCase;

final class HealthTest extends TestCase
{
    public function testClientReadsTheHealthOfThePlatform(): void
    {
        $answer = [
            'status' => 'healthy',
            'kernel_version' => '0.5.0',
            'api_versions' => ['v1'],
            'queue' => ['transport' => 'amqp', 'lag_seconds' => 0, 'rate_per_minute' => 4],
            'delivery' => ['lag_seconds' => 2, 'dead_events' => 1],
        ];
        self::assertSame('', Contract::responseErrors('getHealth', 200, $answer));
        $platform = (new FakePlatform())->willAnswer(200, $answer);

        $health = Sdk::client($platform)->health();

        self::assertSame('/v1/health', $platform->requests[0]->getUri()->getPath());
        self::assertTrue($health->isHealthy());
        self::assertSame(['healthy', '0.5.0', ['v1']], [$health->status, $health->kernelVersion, $health->apiVersions]);
    }

    /**
     * Only "status" is required by the contract.
     */
    public function testHealthWithTheStatusOnlyIsRead(): void
    {
        $platform = (new FakePlatform())->willAnswer(200, ['status' => 'degraded']);

        $health = Sdk::client($platform)->health();

        self::assertFalse($health->isHealthy());
        self::assertSame([null, []], [$health->kernelVersion, $health->apiVersions]);
    }
}
