<?php

declare(strict_types=1);

namespace OxidNova\MerchantSdk;

use RuntimeException;

/**
 * The environment of the merchant application does not give a value that the SDK needs.
 *
 * @api The caller is the merchant application.
 */
final class InvalidConfiguration extends RuntimeException
{
    public static function missing(string $variable): self
    {
        return new self('The environment variable ' . $variable . ' is not set.');
    }

    public static function notHttps(string $variable): self
    {
        return new self('The environment variable ' . $variable . ' must be an address that starts with "https://".');
    }
}
