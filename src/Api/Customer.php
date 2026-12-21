<?php

declare(strict_types=1);

namespace OxidNova\MerchantSdk\Api;

/**
 * A customer of the platform (schema "Customer" of the contract).
 *
 * @api The caller is the merchant application.
 */
final readonly class Customer
{
    /**
     * @param string|null $externalId the ID of the customer in a system of the merchant
     * @param bool|null $active null when the answer does not say it
     * @param list<Address> $addresses
     */
    private function __construct(
        public string $id,
        public ?string $externalId,
        public string $email,
        public ?bool $active,
        public CustomerProfile $profile,
        public array $addresses,
    ) {
    }

    /**
     * @param array<array-key, mixed> $fields
     */
    public static function fromAnswer(array $fields): self
    {
        $answer = new Answer($fields, 'customer');
        $addresses = [];
        foreach ($answer->optionalList('addresses') as $address) {
            $addresses[] = Address::fromAnswer(new Answer(is_array($address) ? $address : [], 'address'));
        }

        return new self(
            $answer->text('id'),
            $answer->optionalText('external_id'),
            $answer->text('email'),
            $answer->optionalFlag('active'),
            CustomerProfile::fromAnswer($answer),
            $addresses,
        );
    }
}
