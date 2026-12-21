<?php

declare(strict_types=1);

namespace OxidNova\MerchantSdk\Api;

use OxidNova\MerchantSdk\Http\Transport;

/**
 * The catalog of the platform: products and categories. Each call needs the scope "catalog:read".
 *
 * @api The caller is the merchant application.
 */
final readonly class Catalog
{
    public function __construct(private Transport $transport)
    {
    }

    /**
     * A SKU that the platform does not have is an ApiProblem with status 404.
     */
    public function product(string $sku): Product
    {
        return Product::fromAnswer($this->transport->call('getProduct', ['sku' => $sku]));
    }

    /**
     * One page of products. For the next page, call again with ProductQuery::after($page->nextCursor).
     */
    public function products(ProductQuery $query = new ProductQuery()): ProductPage
    {
        $answer = new Answer($this->transport->call('listProducts', [], null, $query->parameters()), 'product page');
        $products = [];
        foreach ($answer->optionalList('data') as $fields) {
            $products[] = Product::fromAnswer(is_array($fields) ? $fields : []);
        }

        return new ProductPage($products, $answer->optionalText('next_cursor'));
    }

    /**
     * @param string|null $cursor "nextCursor" of the page before; null for the first page
     * @param int|null $limit 1 to 500; null for the page size of the platform (100)
     */
    public function categories(?string $cursor = null, ?int $limit = null): CategoryPage
    {
        $query = (new ProductQuery($cursor, $limit))->parameters();
        $answer = new Answer($this->transport->call('listCategories', [], null, $query), 'category page');
        $categories = [];
        foreach ($answer->optionalList('data') as $fields) {
            $categories[] = Category::fromAnswer(is_array($fields) ? $fields : []);
        }

        return new CategoryPage($categories, $answer->optionalText('next_cursor'));
    }
}
