<?php

declare(strict_types=1);

namespace OxidNova\MerchantSdk\Event;

use RuntimeException;

/**
 * A text is no event of the platform.
 *
 * @api The caller is the merchant application.
 */
final class InvalidEvent extends RuntimeException
{
    public static function notAnObject(): self
    {
        return new self('The body is no JSON object.');
    }

    public static function field(string $field): self
    {
        return new self('The event has no valid ' . $field . '.');
    }
}
