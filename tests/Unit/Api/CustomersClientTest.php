<?php

declare(strict_types=1);

namespace OxidNova\MerchantSdk\Tests\Unit\Api;

use OxidNova\MerchantSdk\Problem\ApiProblem;
use OxidNova\MerchantSdk\Tests\Support\Contract;
use OxidNova\MerchantSdk\Tests\Support\FakePlatform;
use OxidNova\MerchantSdk\Tests\Support\Fixtures;
use OxidNova\MerchantSdk\Tests\Support\Sdk;
use PHPUnit\Framework\TestCase;

/**
 * Contract test of the typed client for customers: the request agrees with the OpenAPI file
 * "merchant-api.v1.yaml", and the client reads an answer that agrees with it.
 */
final class CustomersClientTest extends TestCase
{
    public function testClientReadsACustomer(): void
    {
        self::assertSame('', Contract::responseErrors('getCustomer', 200, Fixtures::customer()));
        $platform = (new FakePlatform())->willAnswer(200, Fixtures::customer());

        $customer = Sdk::client($platform)->customers()->get('0123456789abcdef0123456789abcdef');

        self::assertSame('/v1/customers/0123456789abcdef0123456789abcdef', $platform->requests[0]->getUri()->getPath());
        self::assertSame('Bearer token-1', $platform->requests[0]->getHeaderLine('Authorization'));
        self::assertSame(
            ['0123456789abcdef0123456789abcdef', 'ERP-7', 'ada@example.com', true],
            [$customer->id, $customer->externalId, $customer->email, $customer->active],
        );
        $profile = $customer->profile;
        self::assertSame(['Ada', 'Miller', 'Acme GmbH'], [$profile->firstName, $profile->lastName, $profile->company]);
        self::assertSame(
            ['DE123456789', 'b2b', 'wholesale'],
            [$profile->vatId, $profile->customerGroup, $profile->priceList],
        );
        [$home, $work] = $customer->addresses;
        self::assertSame(
            ['Main Street 1', 'Floor 2', '79098', 'Freiburg', 'BW', 'DE'],
            [$home->street, $home->street2, $home->postalCode, $home->city, $home->region, $home->country],
        );
        self::assertSame(
            ['Ada', 'Miller', 'Acme GmbH', '+49 761 1234', 'DE123456789'],
            [
                $home->recipient->firstName,
                $home->recipient->lastName,
                $home->recipient->company,
                $home->recipient->phone,
                $home->recipient->vatId,
            ],
        );
        self::assertSame(['Factory Road 5', null, null], [$work->street, $work->region, $work->recipient->firstName]);
    }

    public function testClientReadsACustomerThatHasOnlyTheRequiredFields(): void
    {
        $answer = ['id' => 'c-1', 'email' => 'ada@example.com'];
        self::assertSame('', Contract::responseErrors('getCustomer', 200, $answer));
        $platform = (new FakePlatform())->willAnswer(200, $answer);

        $customer = Sdk::client($platform)->customers()->get('c-1');

        self::assertSame(['c-1', null, 'ada@example.com', null], [
            $customer->id,
            $customer->externalId,
            $customer->email,
            $customer->active,
        ]);
        self::assertSame([], $customer->addresses);
        self::assertNull($customer->profile->lastName);
        self::assertNull($customer->profile->customerGroup);
    }

    public function testIdIsEncodedInThePath(): void
    {
        $platform = (new FakePlatform())->willAnswer(200, ['id' => 'a/b c', 'email' => 'ada@example.com']);

        Sdk::client($platform)->customers()->get('a/b c');

        self::assertSame('/v1/customers/a%2Fb%20c', $platform->requests[0]->getUri()->getPath());
    }

    public function testCustomerThatThePlatformDoesNotHaveIsAProblem(): void
    {
        $platform = (new FakePlatform())->willAnswer(404, Fixtures::problem(404, 'Not Found'));

        try {
            Sdk::client($platform)->customers()->get('none');
            self::fail('No problem was thrown.');
        } catch (ApiProblem $problem) {
            self::assertSame(404, $problem->status);
        }
    }
}
