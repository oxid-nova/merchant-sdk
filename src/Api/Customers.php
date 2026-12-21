<?php

declare(strict_types=1);

namespace OxidNova\MerchantSdk\Api;

use OxidNova\MerchantSdk\Http\Transport;

/**
 * The customers of the platform. Each call needs the scope "customers:read".
 *
 * @api The caller is the merchant application.
 */
final readonly class Customers
{
    public function __construct(private Transport $transport)
    {
    }

    /**
     * @param string $id the ID of the customer, as the event "customer.created" gives it
     *
     * A customer that the platform does not have is an ApiProblem with status 404.
     */
    public function get(string $id): Customer
    {
        return Customer::fromAnswer($this->transport->call('getCustomer', ['customerId' => $id]));
    }
}
