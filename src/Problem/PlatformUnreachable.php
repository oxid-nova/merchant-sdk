<?php

declare(strict_types=1);

namespace OxidNova\MerchantSdk\Problem;

use Psr\Http\Client\ClientExceptionInterface;
use RuntimeException;

/**
 * The platform gave no answer to a call (no connection, TLS failure, timeout). For a call that changes
 * state, the platform possibly did the change.
 *
 * @api The caller is the merchant application.
 */
final class PlatformUnreachable extends RuntimeException
{
    public static function during(string $operationId, ClientExceptionInterface $failure): self
    {
        return new self($operationId . ': the platform gave no answer. ' . $failure->getMessage(), 0, $failure);
    }
}
