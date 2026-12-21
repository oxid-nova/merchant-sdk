<?php

declare(strict_types=1);

namespace OxidNova\MerchantSdk\Tests\Unit\Api;

use OxidNova\MerchantSdk\Api\Operations;
use OxidNova\PlatformContracts\Api\MerchantApi;
use PHPUnit\Framework\TestCase;

/**
 * The SDK is made from the contract file and not from kernel code (architecture document, Appendix A.6
 * rule 3). The list of the operations in the SDK is written by hand (owner decision 2026-12-18); this test
 * compares it with the OpenAPI file.
 */
final class OperationsTest extends TestCase
{
    /** The operations that the platform implements today (kernel 0.8.0 with the domain modules 0.2.0). */
    private const array IMPLEMENTED = [
        'createToken',
        'disablePlugin',
        'enablePlugin',
        'getCustomer',
        'getHealth',
        'getPlugin',
        'getProduct',
        'listCategories',
        'listPlugins',
        'listProducts',
        'registerPlugin',
        'uninstallPlugin',
    ];

    public function testSdkHasExactlyTheOperationsThatThePlatformImplements(): void
    {
        $names = array_keys(Operations::ALL);
        sort($names);

        self::assertSame(self::IMPLEMENTED, $names);
    }

    public function testEachOperationHasTheMethodThePathAndTheSecurityOfTheContract(): void
    {
        $contract = MerchantApi::version1();
        foreach (Operations::ALL as $operationId => [$method, $path, $withToken]) {
            $operation = $contract->operation($operationId);

            self::assertSame($operation->method, $method, $operationId);
            self::assertSame($operation->path, $path, $operationId);
            self::assertSame($operation->needsToken, $withToken, $operationId . ': token');
        }
    }
}
