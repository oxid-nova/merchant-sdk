<?php

declare(strict_types=1);

namespace OxidNova\MerchantSdk\Event;

/**
 * The signing keys of the merchant modules. The platform makes the key of a plugin; the operator reads it
 * with "vendor/bin/kernel plugin:signing-key <name>" and gives it to the merchant application as a secret.
 *
 * @api The merchant application can implement it for its own secret store.
 */
interface SigningKeys
{
    /**
     * @return string|null null when the application does not have the key of the module
     */
    public function keyOf(string $module): ?string;
}
