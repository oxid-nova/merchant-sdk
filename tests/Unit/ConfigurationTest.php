<?php

declare(strict_types=1);

namespace OxidNova\MerchantSdk\Tests\Unit;

use OxidNova\MerchantSdk\Configuration;
use OxidNova\MerchantSdk\InvalidConfiguration;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The connection to the platform comes from the environment of the merchant application. A missing value
 * stops the application with the name of the variable: there is no default.
 */
final class ConfigurationTest extends TestCase
{
    private const array ENVIRONMENT = [
        'PLATFORM_API_URL' => 'https://platform.internal:8443/',
        'PLATFORM_CLIENT_ID' => 'erp',
        'PLATFORM_CLIENT_CERTIFICATE' => '/run/merchant/tls/client.pem',
        'PLATFORM_CLIENT_KEY' => '/run/merchant/tls/client.key',
        'PLATFORM_CA_CERTIFICATE' => '/run/merchant/tls/ca.pem',
    ];

    public function testConfigurationIsReadFromTheEnvironment(): void
    {
        $configuration = Configuration::fromEnvironment(self::ENVIRONMENT + ['OTHER' => 'x']);

        self::assertSame('https://platform.internal:8443', $configuration->apiUrl, 'Without the last "/".');
        self::assertSame(
            ['erp', '/run/merchant/tls/client.pem', '/run/merchant/tls/client.key', '/run/merchant/tls/ca.pem'],
            [$configuration->clientId, $configuration->certificate, $configuration->key, $configuration->authority],
        );
    }

    #[DataProvider('variables')]
    public function testMissingVariableIsNamed(string $variable): void
    {
        $this->expectException(InvalidConfiguration::class);
        $this->expectExceptionMessage($variable);

        Configuration::fromEnvironment(array_diff_key(self::ENVIRONMENT, [$variable => '']));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function variables(): iterable
    {
        foreach (array_keys(self::ENVIRONMENT) as $variable) {
            yield $variable => [$variable];
        }
    }

    public function testUrlWithoutTlsIsRefused(): void
    {
        $this->expectException(InvalidConfiguration::class);
        $this->expectExceptionMessage('https');

        Configuration::fromEnvironment(['PLATFORM_API_URL' => 'http://platform.internal:8080'] + self::ENVIRONMENT);
    }

    public function testEnvironmentFileNamesExactlyTheVariablesThatTheSdkReads(): void
    {
        $file = (string) file_get_contents(dirname(__DIR__, 2) . '/.env.dist');
        preg_match_all('/^#?\s?([A-Z][A-Z0-9_]+)=/m', $file, $named);
        $read = [...array_keys(self::ENVIRONMENT), 'MERCHANT_BASE_URL'];
        sort($read);
        sort($named[1]);

        self::assertSame($read, $named[1]);
    }
}
