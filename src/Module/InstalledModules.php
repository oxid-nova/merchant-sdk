<?php

declare(strict_types=1);

namespace OxidNova\MerchantSdk\Module;

/**
 * The merchant modules of the application: each installed Composer package that has "extra.platform" in
 * its composer.json (architecture document, section 9.3). A package of "require-dev" is no module.
 *
 * @api The caller is the merchant application.
 */
final readonly class InstalledModules
{
    /**
     * @param string $file "vendor/composer/installed.json" of the merchant application
     *
     * @return list<Module>
     */
    public static function fromFile(string $file): array
    {
        $installed = is_file($file) ? json_decode((string) file_get_contents($file), true) : null;
        if (!is_array($installed) || !is_array($installed['packages'] ?? null)) {
            throw InvalidModule::notReadable($file);
        }
        $development = is_array($installed['dev-package-names'] ?? null) ? $installed['dev-package-names'] : [];
        $modules = [];
        foreach ($installed['packages'] as $package) {
            $module = is_array($package) ? self::module($package) : null;
            if ($module !== null && !in_array($module->name, $development, true)) {
                $modules[] = $module;
            }
        }

        return $modules;
    }

    /**
     * @param array<array-key, mixed> $package
     */
    private static function module(array $package): ?Module
    {
        $extra = $package['extra'] ?? null;
        if (!is_array($extra) || !array_key_exists('platform', $extra)) {
            return null;
        }
        $name = $package['name'] ?? null;
        $version = $package['version'] ?? null;
        if (!is_string($name) || !is_string($version)) {
            throw InvalidModule::manifest('(no name)');
        }
        $manifest = $extra['platform'];
        if (!is_array($manifest) || array_is_list($manifest)) {
            throw InvalidModule::manifest($name);
        }

        /** @var array<string, mixed> $manifest */
        return new Module($name, (string) preg_replace('/^v(?=\d)/', '', $version), $manifest);
    }
}
