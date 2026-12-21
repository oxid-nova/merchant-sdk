<?php

declare(strict_types=1);

namespace OxidNova\MerchantSdk\Tests\Unit\Api;

use DateTimeImmutable;
use OxidNova\MerchantSdk\Api\ProductQuery;
use OxidNova\MerchantSdk\Problem\ApiProblem;
use OxidNova\MerchantSdk\Tests\Support\Contract;
use OxidNova\MerchantSdk\Tests\Support\FakePlatform;
use OxidNova\MerchantSdk\Tests\Support\Fixtures;
use OxidNova\MerchantSdk\Tests\Support\Sdk;
use PHPUnit\Framework\TestCase;

/**
 * Contract test of the typed client for the catalog: each request agrees with the OpenAPI file
 * "merchant-api.v1.yaml", and the client reads an answer that agrees with it.
 */
final class CatalogClientTest extends TestCase
{
    public function testClientReadsAProduct(): void
    {
        self::assertSame('', Contract::responseErrors('getProduct', 200, Fixtures::product()));
        $platform = (new FakePlatform())->willAnswer(200, Fixtures::product());

        $product = Sdk::client($platform)->catalog()->product('SHOE 42/A');

        self::assertSame('/v1/products/SHOE%2042%2FA', $platform->requests[0]->getUri()->getPath());
        self::assertSame('Bearer token-1', $platform->requests[0]->getHeaderLine('Authorization'));
        self::assertSame(['SHOE-42', 'SHOE', true], [$product->sku, $product->parentSku, $product->active]);
        self::assertSame(['de' => 'Schuh', 'en' => 'Shoe'], $product->name);
        self::assertSame(['en' => 'A shoe.'], $product->description);
        self::assertSame(['shoes', 'sale'], $product->categories);
        self::assertSame('2026-12-20T08:30:00+00:00', $product->updatedAt);
        self::assertSame(['size' => 42, 'colors' => ['black', 'white']], $product->details->attributes);
        self::assertSame([['url' => 'https://media.example/shoe.jpg', 'position' => 1]], $product->details->media);
        self::assertSame(
            ['4006381333931', 850, 'standard'],
            [$product->details->ean, $product->details->weightInGrams, $product->details->taxClass],
        );
    }

    public function testClientReadsAProductThatHasOnlyTheRequiredFields(): void
    {
        $answer = ['sku' => 'PLAIN-1', 'name' => ['en' => 'Plain'], 'active' => false];
        self::assertSame('', Contract::responseErrors('getProduct', 200, $answer));
        $platform = (new FakePlatform())->willAnswer(200, $answer);

        $product = Sdk::client($platform)->catalog()->product('PLAIN-1');

        self::assertSame(['PLAIN-1', null, false], [$product->sku, $product->parentSku, $product->active]);
        self::assertSame([[], [], []], [$product->description, $product->categories, $product->details->media]);
        self::assertNull($product->details->ean);
        self::assertNull($product->updatedAt);
    }

    public function testProductThatThePlatformDoesNotHaveIsAProblem(): void
    {
        $platform = (new FakePlatform())->willAnswer(404, Fixtures::problem(404, 'Not Found'));

        try {
            Sdk::client($platform)->catalog()->product('NONE');
            self::fail('No problem was thrown.');
        } catch (ApiProblem $problem) {
            self::assertSame(404, $problem->status);
        }
    }

    public function testClientReadsAPageOfProductsWithTheFiltersOfTheContract(): void
    {
        $products = [Fixtures::product(), Fixtures::product(['sku' => 'SHOE-43'])];
        $answer = ['data' => $products, 'next_cursor' => 'abc'];
        self::assertSame('', Contract::responseErrors('listProducts', 200, $answer));
        $platform = (new FakePlatform())->willAnswer(200, $answer);
        $query = new ProductQuery('c1', 50, new DateTimeImmutable('2026-12-05T13:00:00+01:00'), 'shoes & more');

        $page = Sdk::client($platform)->catalog()->products($query);

        $uri = $platform->requests[0]->getUri();
        parse_str($uri->getQuery(), $sent);
        self::assertSame('/v1/products', $uri->getPath());
        self::assertSame([
            'cursor' => 'c1',
            'limit' => '50',
            'updated_since' => '2026-12-05T13:00:00+01:00',
            'category' => 'shoes & more',
        ], $sent);
        self::assertSame(['SHOE-42', 'SHOE-43'], array_column($page->products, 'sku'));
        self::assertSame('abc', $page->nextCursor);
    }

    public function testFirstPageOfProductsHasNoQueryAndTheLastPageHasNoCursor(): void
    {
        $platform = (new FakePlatform())->willAnswer(200, ['data' => [], 'next_cursor' => null]);

        $page = Sdk::client($platform)->catalog()->products();

        self::assertSame('', $platform->requests[0]->getUri()->getQuery());
        self::assertSame([], $page->products);
        self::assertNull($page->nextCursor);
    }

    public function testClientReadsAPageOfCategories(): void
    {
        $answer = [
            'data' => [
                ['key' => 'shoes', 'parent_key' => null, 'name' => ['en' => 'Shoes'], 'position' => 1],
                ['key' => 'sneakers', 'parent_key' => 'shoes', 'name' => ['en' => 'Sneakers']],
            ],
            'next_cursor' => 'next',
        ];
        self::assertSame('', Contract::responseErrors('listCategories', 200, $answer));
        $platform = (new FakePlatform())->willAnswer(200, $answer);

        $page = Sdk::client($platform)->catalog()->categories('c1', 2);

        $uri = $platform->requests[0]->getUri();
        self::assertSame(['/v1/categories', 'cursor=c1&limit=2'], [$uri->getPath(), $uri->getQuery()]);
        [$shoes, $sneakers] = $page->categories;
        self::assertSame(['shoes', null, 1], [$shoes->key, $shoes->parentKey, $shoes->position]);
        self::assertSame(['sneakers', 'shoes', null], [$sneakers->key, $sneakers->parentKey, $sneakers->position]);
        self::assertSame(['en' => 'Sneakers'], $sneakers->name);
        self::assertSame('next', $page->nextCursor);
    }
}
