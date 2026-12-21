<?php

declare(strict_types=1);

namespace OxidNova\MerchantSdk\Api;

/**
 * The person or company of an address.
 *
 * @api The caller is the merchant application.
 */
final readonly class AddressRecipient
{
    private function __construct(
        public ?string $firstName,
        public string $lastName,
        public ?string $company,
        public ?string $phone,
        public ?string $vatId,
    ) {
    }

    public static function fromAnswer(Answer $address): self
    {
        return new self(
            $address->optionalText('first_name'),
            $address->text('last_name'),
            $address->optionalText('company'),
            $address->optionalText('phone'),
            $address->optionalText('vat_id'),
        );
    }
}
