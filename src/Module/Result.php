<?php

declare(strict_types=1);

namespace OxidNova\MerchantSdk\Module;

/**
 * The result of the registration of one merchant module.
 *
 * @api The caller is the merchant application.
 */
final readonly class Result
{
    /**
     * @param string $module the name of the merchant module
     * @param string $pluginId the ID of the plugin in the registry of the platform
     * @param string $registeredVersion the version that the platform has
     */
    public function __construct(
        public string $module,
        public Outcome $outcome,
        public string $pluginId,
        public string $registeredVersion,
    ) {
    }
}
