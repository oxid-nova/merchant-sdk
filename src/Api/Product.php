<?php

declare(strict_types=1);

namespace OxidNova\MerchantSdk\Api;

/**
 * A product of the catalog (schema "Product" of the contract). The business key is the SKU.
 *
 * @api The caller is the merchant application.
 */
final readonly class Product
{
    /**
     * @param string|null $parentSku the SKU of the parent product of a variant
     * @param array<string, string> $name language (BCP 47) => text
     * @param array<string, string> $description language (BCP 47) => text
     * @param list<string> $categories the keys of the categories
     * @param string|null $updatedAt ISO 8601 with time zone
     */
    private function __construct(
        public string $sku,
        public ?string $parentSku,
        public bool $active,
        public array $name,
        public array $description,
        public array $categories,
        public ?string $updatedAt,
        public ProductDetails $details,
    ) {
    }

    /**
     * @param array<array-key, mixed> $fields
     */
    public static function fromAnswer(array $fields): self
    {
        $answer = new Answer($fields, 'product');

        return new self(
            $answer->text('sku'),
            $answer->optionalText('parent_sku'),
            $answer->flag('active'),
            $answer->optionalTextMap('name'),
            $answer->optionalTextMap('description'),
            $answer->optionalTexts('categories'),
            $answer->optionalText('updated_at'),
            ProductDetails::fromAnswer($answer),
        );
    }
}
