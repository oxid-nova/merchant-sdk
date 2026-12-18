<?php

declare(strict_types=1);

namespace OxidNova\MerchantSdk\Tests\Support;

use Composer\InstalledVersions;
use Opis\JsonSchema\Errors\ErrorFormatter;
use Opis\JsonSchema\Validator;
use OxidNova\PlatformContracts\Api\MerchantApi;
use OxidNova\PlatformContracts\Api\SchemaError;
use Psr\Http\Message\RequestInterface;
use RuntimeException;

/**
 * The public contracts (oxid-nova/platform-contracts), as the tests of the SDK read them. The SDK itself
 * does not read the contract files at run time.
 */
final class Contract
{
    private const string BASE_URI = 'https://contracts.test/';

    /**
     * @return string the errors of the JSON body of a request against the operation; empty when valid
     */
    public static function requestErrors(string $operationId, RequestInterface $request): string
    {
        $body = json_decode((string) $request->getBody(), false, 64, JSON_THROW_ON_ERROR);

        return self::text(MerchantApi::version1()->requestErrors($operationId, 'application/json', $body));
    }

    /**
     * @param array<array-key, mixed> $body
     *
     * @return string the errors of a response body against the operation and the status; empty when valid
     */
    public static function responseErrors(string $operationId, int $status, array $body): string
    {
        $document = json_decode((string) json_encode($body), false);

        return self::text(MerchantApi::version1()->responseErrors($operationId, $status, $document));
    }

    /**
     * @param string $schema the file below "schemas", for example "common/event-envelope.json"
     *
     * @return string the errors of the JSON text against the schema; empty when valid
     */
    public static function schemaErrors(string $schema, string $json): string
    {
        $contracts = InstalledVersions::getInstallPath('oxid-nova/platform-contracts');
        if ($contracts === null) {
            throw new RuntimeException('oxid-nova/platform-contracts is not installed.');
        }
        $validator = new Validator();
        $validator->resolver()?->registerPrefix(self::BASE_URI, $contracts . '/schemas');
        $error = $validator->validate(json_decode($json, false), self::BASE_URI . $schema)->error();

        return $error === null ? '' : (string) json_encode((new ErrorFormatter())->format($error));
    }

    /**
     * @param list<SchemaError> $errors
     */
    private static function text(array $errors): string
    {
        $lines = array_map(static fn (SchemaError $error): string => $error->pointer . ': ' . $error->message, $errors);

        return implode('; ', $lines);
    }
}
