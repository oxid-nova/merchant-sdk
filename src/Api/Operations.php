<?php

declare(strict_types=1);

namespace OxidNova\MerchantSdk\Api;

/**
 * The operations of the public API that this SDK calls: method, path below "/v1" and "needs a token".
 * The list is written by hand from "merchant-api.v1.yaml"; Tests\Unit\Api\OperationsTest compares it with
 * the contract file. An operation that the platform does not implement yet (status 501) is not here.
 */
final readonly class Operations
{
    /** @var array<string, array{string, string, bool}> */
    public const array ALL = [
        'createToken' => ['POST', '/oauth/token', false],
        'getHealth' => ['GET', '/health', false],
        'listPlugins' => ['GET', '/plugins', true],
        'registerPlugin' => ['POST', '/plugins', true],
        'getPlugin' => ['GET', '/plugins/{pluginId}', true],
        'uninstallPlugin' => ['DELETE', '/plugins/{pluginId}', true],
        'enablePlugin' => ['POST', '/plugins/{pluginId}/enable', true],
        'disablePlugin' => ['POST', '/plugins/{pluginId}/disable', true],
        'listProducts' => ['GET', '/products', true],
        'getProduct' => ['GET', '/products/{sku}', true],
        'listCategories' => ['GET', '/categories', true],
        'getCustomer' => ['GET', '/customers/{customerId}', true],
    ];

    /**
     * @param array<string, string> $parameters the values for the "{name}" parts of the path
     * @param array<string, string> $query the query parameters of the call
     *
     * @return string the path of a call with its query, with each value encoded
     */
    public static function path(string $operationId, array $parameters, array $query = []): string
    {
        $path = '/v1' . self::ALL[$operationId][1];
        foreach ($parameters as $name => $value) {
            $path = str_replace('{' . $name . '}', rawurlencode($value), $path);
        }

        return $query === [] ? $path : $path . '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986);
    }
}
