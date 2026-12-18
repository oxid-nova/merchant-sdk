<?php

declare(strict_types=1);

namespace OxidNova\MerchantSdk\Module;

/**
 * A merchant module of the application: a Composer package with "extra.platform" in its composer.json.
 *
 * @api The caller is the merchant application.
 */
final readonly class Module
{
    /**
     * @param array<string, mixed> $manifest "extra.platform": "api", and optionally "scopes", "events", "hooks"
     */
    public function __construct(public string $name, public string $version, public array $manifest)
    {
    }

    public function hasEvents(): bool
    {
        return ($this->manifest['events'] ?? []) !== [];
    }
}
