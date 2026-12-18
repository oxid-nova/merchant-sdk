<?php

declare(strict_types=1);

namespace OxidNova\MerchantSdk\Tests\Support;

use Nyholm\Psr7\Factory\Psr17Factory;
use OxidNova\MerchantSdk\Auth\AccessTokens;
use OxidNova\MerchantSdk\Http\Transport;
use OxidNova\MerchantSdk\PlatformClient;

/**
 * The SDK as an application builds it, with the platform of the tests in place of the network.
 */
final class Sdk
{
    public static function client(FakePlatform $platform, ?TestClock $clock = null): PlatformClient
    {
        return new PlatformClient(self::transport($platform, $clock));
    }

    public static function transport(FakePlatform $platform, ?TestClock $clock = null): Transport
    {
        $factory = new Psr17Factory();
        $tokens = new AccessTokens($platform, $factory, $factory, $clock ?? new TestClock(), FakePlatform::URL, 'erp');

        return new Transport($platform, $factory, $factory, $tokens, FakePlatform::URL);
    }
}
