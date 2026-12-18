<?php

declare(strict_types=1);

namespace OxidNova\MerchantSdk\Tests\Unit\Module;

use OxidNova\MerchantSdk\Configuration;
use OxidNova\MerchantSdk\InvalidConfiguration;
use OxidNova\MerchantSdk\Module\RegisterCommand;
use OxidNova\MerchantSdk\PlatformClient;
use OxidNova\MerchantSdk\Tests\Support\FakePlatform;
use OxidNova\MerchantSdk\Tests\Support\Fixtures;
use OxidNova\MerchantSdk\Tests\Support\Sdk;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * The command "platform:register" of "vendor/bin/merchant-sdk".
 */
final class RegisterCommandTest extends TestCase
{
    private const array ENVIRONMENT = [
        'PLATFORM_API_URL' => FakePlatform::URL,
        'PLATFORM_CLIENT_ID' => 'operator',
        'PLATFORM_CLIENT_CERTIFICATE' => '/run/merchant/tls/client.pem',
        'PLATFORM_CLIENT_KEY' => '/run/merchant/tls/client.key',
        'PLATFORM_CA_CERTIFICATE' => '/run/merchant/tls/ca.pem',
        'MERCHANT_BASE_URL' => 'https://merchant.internal:8443/',
    ];

    public function testCommandRegistersTheInstalledModulesAndPrintsEachResult(): void
    {
        $platform = (new FakePlatform())->willAnswer(200, ['data' => []])->willAnswer(201, Fixtures::plugin());
        $command = $this->command($platform, self::ENVIRONMENT);

        $exitCode = $command->execute(['installed' => $this->installed('1.3.0')]);

        self::assertSame(0, $exitCode, $command->getDisplay());
        self::assertSame(
            'acme/erp-connector: registered (plugin ' . Fixtures::PLUGIN_ID . ", version 1.3.0)\n",
            $command->getDisplay(true),
        );
        $sent = (array) json_decode((string) $platform->requests[1]->getBody(), true);
        self::assertSame('https://merchant.internal:8443', $sent['base_url'], 'Without the last "/".');
    }

    public function testSecondRunChangesNothing(): void
    {
        $platform = (new FakePlatform())->willAnswer(200, ['data' => [Fixtures::plugin()]]);
        $command = $this->command($platform, self::ENVIRONMENT);

        $exitCode = $command->execute(['installed' => $this->installed('1.3.0')]);

        self::assertSame(0, $exitCode);
        self::assertStringContainsString('acme/erp-connector: unchanged', $command->getDisplay());
        self::assertCount(1, $platform->requests);
    }

    public function testModuleWithAnotherVersionOnThePlatformFailsTheCommand(): void
    {
        $platform = (new FakePlatform())->willAnswer(200, ['data' => [Fixtures::plugin()]]);
        $command = $this->command($platform, self::ENVIRONMENT);

        $exitCode = $command->execute(['installed' => $this->installed('1.4.0')]);

        self::assertSame(1, $exitCode);
        self::assertStringContainsString('acme/erp-connector: version differs', $command->getDisplay());
        self::assertStringContainsString('version 1.3.0', $command->getDisplay());
    }

    public function testCommandNeedsTheAddressOfTheApplication(): void
    {
        $environment = array_diff_key(self::ENVIRONMENT, ['MERCHANT_BASE_URL' => '']);

        $this->expectException(InvalidConfiguration::class);
        $this->expectExceptionMessage('MERCHANT_BASE_URL');

        $this->command(new FakePlatform(), $environment)->execute(['installed' => $this->installed('1.3.0')]);
    }

    /**
     * @param array<string, string> $environment
     */
    private function command(FakePlatform $platform, array $environment): CommandTester
    {
        $connect = static function (Configuration $configuration) use ($platform): PlatformClient {
            self::assertSame('operator', $configuration->clientId);

            return Sdk::client($platform);
        };

        return new CommandTester(new RegisterCommand($connect, $environment));
    }

    private function installed(string $version): string
    {
        $package = [
            'name' => 'acme/erp-connector',
            'version' => $version,
            'extra' => ['platform' => ['api' => 'v1', 'events' => ['order.created@1']]],
        ];
        $file = (string) tempnam(sys_get_temp_dir(), 'installed');
        file_put_contents($file, json_encode(['packages' => [$package]], JSON_THROW_ON_ERROR));

        return $file;
    }
}
