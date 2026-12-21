<?php

declare(strict_types=1);

namespace OxidNova\MerchantSdk\Api;

/**
 * A category of the catalog (schema "Category" of the contract). The business key is the key.
 *
 * @api The caller is the merchant application.
 */
final readonly class Category
{
    /**
     * @param string|null $parentKey the key of the category above
     * @param array<string, string> $name language (BCP 47) => text
     */
    private function __construct(
        public string $key,
        public ?string $parentKey,
        public array $name,
        public ?int $position,
    ) {
    }

    /**
     * @param array<array-key, mixed> $fields
     */
    public static function fromAnswer(array $fields): self
    {
        $answer = new Answer($fields, 'category');

        return new self(
            $answer->text('key'),
            $answer->optionalText('parent_key'),
            $answer->optionalTextMap('name'),
            $answer->optionalNumber('position'),
        );
    }
}
