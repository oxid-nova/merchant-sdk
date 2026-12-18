<?php

declare(strict_types=1);

namespace OxidNova\MerchantSdk\Tests\Unit\Event;

use OxidNova\MerchantSdk\Event\SigningKeyFiles;
use PHPUnit\Framework\TestCase;

/**
 * The signing key of a module is a secret of the merchant application: a mounted file, not a value in the
 * code or in the image. The file is read for each request, so that a new key needs no restart.
 */
final class SigningKeyFilesTest extends TestCase
{
    public function testKeyOfAModuleIsTheTextOfItsFile(): void
    {
        $folder = sys_get_temp_dir() . '/keys-' . bin2hex(random_bytes(4));
        mkdir($folder);
        $keys = new SigningKeyFiles($folder);

        self::assertNull($keys->keyOf('acme/erp-connector'));

        file_put_contents($folder . '/acme.erp-connector.key', "a-key-made-by-the-test\n");
        self::assertSame('a-key-made-by-the-test', $keys->keyOf('acme/erp-connector'));

        file_put_contents($folder . '/acme.erp-connector.key', '');
        self::assertNull($keys->keyOf('acme/erp-connector'), 'An empty file is no key.');
    }

    public function testModuleNameCannotLeaveTheFolder(): void
    {
        $keys = new SigningKeyFiles(sys_get_temp_dir());

        self::assertNull($keys->keyOf('../../etc/passwd'));
        self::assertNull($keys->keyOf("acme/erp-connector\n"));
    }
}
