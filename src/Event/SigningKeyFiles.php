<?php

declare(strict_types=1);

namespace OxidNova\MerchantSdk\Event;

/**
 * Signing keys as files of a folder that is mounted into the container as a secret: the key of the module
 * "acme/erp-connector" is the text of the file "acme.erp-connector.key". The file is read for each
 * request, so that a new key needs no restart.
 *
 * @api The caller is the merchant application.
 */
final readonly class SigningKeyFiles implements SigningKeys
{
    private const string PACKAGE_NAME = '~^[a-z0-9]([_.-]?[a-z0-9]+)*/[a-z0-9]([_.-]?[a-z0-9]+)*\z~';

    public function __construct(private string $folder)
    {
    }

    public function keyOf(string $module): ?string
    {
        if (preg_match(self::PACKAGE_NAME, $module) !== 1) {
            return null;
        }
        $file = $this->folder . '/' . str_replace('/', '.', $module) . '.key';
        $key = is_file($file) ? trim((string) file_get_contents($file)) : '';

        return $key === '' ? null : $key;
    }
}
