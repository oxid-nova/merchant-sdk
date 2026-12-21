<?php

declare(strict_types=1);

namespace OxidNova\MerchantSdk\Api;

/**
 * A postal address (schema "common/address.json" of the contract).
 *
 * @api The caller is the merchant application.
 */
final readonly class Address
{
    /**
     * @param string $country ISO 3166-1 alpha-2
     */
    private function __construct(
        public AddressRecipient $recipient,
        public string $street,
        public ?string $street2,
        public string $postalCode,
        public string $city,
        public ?string $region,
        public string $country,
    ) {
    }

    public static function fromAnswer(Answer $address): self
    {
        return new self(
            AddressRecipient::fromAnswer($address),
            $address->text('street'),
            $address->optionalText('street_2'),
            $address->text('postal_code'),
            $address->text('city'),
            $address->optionalText('region'),
            $address->text('country'),
        );
    }
}
