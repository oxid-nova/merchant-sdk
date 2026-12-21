<?php

declare(strict_types=1);

namespace OxidNova\MerchantSdk\Api;

/**
 * One page of "listCategories".
 *
 * @api The caller is the merchant application.
 */
final readonly class CategoryPage
{
    /**
     * @param list<Category> $categories
     * @param string|null $nextCursor the cursor of the next page; null on the last page
     */
    public function __construct(public array $categories, public ?string $nextCursor)
    {
    }
}
