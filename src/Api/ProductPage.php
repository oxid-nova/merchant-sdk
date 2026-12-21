<?php

declare(strict_types=1);

namespace OxidNova\MerchantSdk\Api;

/**
 * One page of "listProducts".
 *
 * @api The caller is the merchant application.
 */
final readonly class ProductPage
{
    /**
     * @param list<Product> $products
     * @param string|null $nextCursor the cursor of the next page; null on the last page
     */
    public function __construct(public array $products, public ?string $nextCursor)
    {
    }
}
