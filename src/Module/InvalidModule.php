<?php

declare(strict_types=1);

namespace OxidNova\MerchantSdk\Module;

use RuntimeException;

/**
 * The installed packages of the merchant application cannot be read as merchant modules.
 *
 * @api The caller is the merchant application.
 */
final class InvalidModule extends RuntimeException
{
    public static function notReadable(string $file): self
    {
        return new self($file . ' is not the list of the installed packages that Composer writes.');
    }

    public static function manifest(string $package): self
    {
        return new self('"extra.platform" in composer.json of the package ' . $package . ' must be an object.');
    }
}
