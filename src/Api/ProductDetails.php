<?php

declare(strict_types=1);

namespace OxidNova\MerchantSdk\Api;

/**
 * The values of a product that describe the article. A value that the product does not have is null.
 *
 * @api The caller is the merchant application.
 */
final readonly class ProductDetails
{
    /**
     * @param array<array-key, mixed> $attributes attribute name => value
     * @param list<array{url: string, position: int|null}> $media
     */
    private function __construct(
        public ?string $ean,
        public ?int $weightInGrams,
        public ?string $taxClass,
        public array $attributes,
        public array $media,
    ) {
    }

    public static function fromAnswer(Answer $product): self
    {
        $media = [];
        foreach ($product->optionalList('media') as $fields) {
            $item = new Answer(is_array($fields) ? $fields : [], 'product media');
            $media[] = ['url' => $item->text('url'), 'position' => $item->optionalNumber('position')];
        }

        return new self(
            $product->optionalText('ean'),
            $product->optionalNumber('weight_g'),
            $product->optionalText('tax_class'),
            $product->optionalList('attributes'),
            $media,
        );
    }
}
