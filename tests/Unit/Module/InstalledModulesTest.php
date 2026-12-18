<?php

declare(strict_types=1);

namespace OxidNova\MerchantSdk\Tests\Unit\Module;

use OxidNova\MerchantSdk\Module\InstalledModules;
use OxidNova\MerchantSdk\Module\InvalidModule;
use OxidNova\MerchantSdk\Tests\Support\Contract;
use PHPUnit\Framework\TestCase;

/**
 * A merchant module is a Composer package that declares what it uses of the platform in "extra.platform"
 * of its composer.json (architecture document, section 9.3). Composer writes that into
 * "vendor/composer/installed.json" of the merchant application.
 */
final class InstalledModulesTest extends TestCase
{
    private const array MANIFEST = ['api' => 'v1', 'events' => ['order.created@1'], 'hooks' => []];

    public function testEachInstalledPackageWithAPlatformBlockIsAModule(): void
    {
        $file = self::installed([
            ['name' => 'psr/log', 'version' => '3.0.2'],
            self::package('acme/erp-connector', '1.3.0', self::MANIFEST),
            self::package('acme/custom-pricing', 'v2.0.1', ['api' => 'v1']),
        ]);

        $modules = InstalledModules::fromFile($file);

        self::assertCount(2, $modules);
        self::assertSame(['acme/erp-connector', '1.3.0'], [$modules[0]->name, $modules[0]->version]);
        self::assertSame(self::MANIFEST, $modules[0]->manifest);
        self::assertTrue($modules[0]->hasEvents());
        self::assertSame(['acme/custom-pricing', '2.0.1', false], [
            $modules[1]->name,
            $modules[1]->version,
            $modules[1]->hasEvents(),
        ]);
        $manifest = (string) json_encode($modules[0]->manifest);
        self::assertSame('', Contract::schemaErrors('plugin/manifest.v1.json', $manifest));
    }

    /**
     * A package of "require-dev" is not in the deployed application.
     */
    public function testDevelopmentPackageIsNoModule(): void
    {
        $file = (string) tempnam(sys_get_temp_dir(), 'installed');
        file_put_contents($file, json_encode([
            'packages' => [
                self::package('acme/erp-connector', '1.3.0', self::MANIFEST),
                self::package('acme/test-module', '1.0.0', self::MANIFEST),
            ],
            'dev-package-names' => ['acme/test-module'],
        ], JSON_THROW_ON_ERROR));

        self::assertSame(['acme/erp-connector'], array_column(InstalledModules::fromFile($file), 'name'));
    }

    public function testApplicationWithoutAModuleHasNoModule(): void
    {
        $file = self::installed([['name' => 'psr/log', 'version' => '3.0.2']]);

        self::assertSame([], InstalledModules::fromFile($file));
    }

    public function testPlatformBlockThatIsNoObjectIsRefused(): void
    {
        $file = self::installed([['name' => 'acme/broken', 'version' => '1.0.0', 'extra' => ['platform' => 'v1']]]);

        $this->expectException(InvalidModule::class);
        $this->expectExceptionMessage('acme/broken');

        InstalledModules::fromFile($file);
    }

    public function testMissingFileIsRefused(): void
    {
        $this->expectException(InvalidModule::class);

        InstalledModules::fromFile(sys_get_temp_dir() . '/no-such-installed.json');
    }

    /**
     * @param array<string, mixed> $platform
     *
     * @return array<string, mixed>
     */
    private static function package(string $name, string $version, array $platform): array
    {
        return ['name' => $name, 'version' => $version, 'extra' => ['platform' => $platform]];
    }

    /**
     * @param list<array<string, mixed>> $packages
     */
    private static function installed(array $packages): string
    {
        $file = (string) tempnam(sys_get_temp_dir(), 'installed');
        file_put_contents($file, json_encode(['packages' => $packages], JSON_THROW_ON_ERROR));

        return $file;
    }
}
