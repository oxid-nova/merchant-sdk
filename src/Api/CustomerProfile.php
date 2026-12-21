<?php

declare(strict_types=1);

namespace OxidNova\MerchantSdk\Api;

/**
 * The values of a customer that describe the person and the terms of trade. A value that the customer does
 * not have is null.
 *
 * @api The caller is the merchant application.
 */
final readonly class CustomerProfile
{
    /**
     * @param string|null $customerGroup the key of the main group of the customer
     * @param string|null $priceList the key of the price list of the customer
     */
    private function __construct(
        public ?string $firstName,
        public ?string $lastName,
        public ?string $company,
        public ?string $vatId,
        public ?string $customerGroup,
        public ?string $priceList,
    ) {
    }

    public static function fromAnswer(Answer $customer): self
    {
        return new self(
            $customer->optionalText('first_name'),
            $customer->optionalText('last_name'),
            $customer->optionalText('company'),
            $customer->optionalText('vat_id'),
            $customer->optionalText('customer_group'),
            $customer->optionalText('price_list'),
        );
    }
}
