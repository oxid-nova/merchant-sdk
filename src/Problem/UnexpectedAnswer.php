<?php

declare(strict_types=1);

namespace OxidNova\MerchantSdk\Problem;

use RuntimeException;

/**
 * An answer of the platform does not agree with the contract.
 *
 * @api The caller is the merchant application.
 */
final class UnexpectedAnswer extends RuntimeException
{
    public static function without(string $what, string $field): self
    {
        return new self('The ' . $what . ' in the answer of the platform has no valid "' . $field . '".');
    }
}
