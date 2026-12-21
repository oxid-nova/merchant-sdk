<?php

declare(strict_types=1);

namespace OxidNova\MerchantSdk\Api;

use DateTimeInterface;

/**
 * The products that the merchant application wants from "listProducts". Without a value: the first page of
 * all products, in the order of their creation. With "updatedSince" the order is the update time.
 *
 * @api The caller is the merchant application.
 */
final readonly class ProductQuery
{
    /**
     * @param string|null $cursor "nextCursor" of the page before, with the same filters; null for the first page
     * @param int|null $limit 1 to 500; null for the page size of the platform (100)
     * @param DateTimeInterface|null $updatedSince only products that changed at this time or later
     * @param string|null $category only products of the category with this key
     */
    public function __construct(
        public ?string $cursor = null,
        public ?int $limit = null,
        public ?DateTimeInterface $updatedSince = null,
        public ?string $category = null,
    ) {
    }

    /**
     * The same query for the page after the page with this cursor.
     */
    public function after(string $cursor): self
    {
        return new self($cursor, $this->limit, $this->updatedSince, $this->category);
    }

    /**
     * @return array<string, string> the query parameters of the contract
     */
    public function parameters(): array
    {
        return array_filter([
            'cursor' => $this->cursor,
            'limit' => $this->limit === null ? null : (string) $this->limit,
            'updated_since' => $this->updatedSince?->format(DateTimeInterface::ATOM),
            'category' => $this->category,
        ], is_string(...));
    }
}
