<?php

declare(strict_types=1);

namespace OxidNova\MerchantSdk\Tests\Unit\Auth;

use OxidNova\MerchantSdk\Problem\ApiProblem;
use OxidNova\MerchantSdk\Tests\Support\FakePlatform;
use OxidNova\MerchantSdk\Tests\Support\Fixtures;
use OxidNova\MerchantSdk\Tests\Support\Sdk;
use OxidNova\MerchantSdk\Tests\Support\TestClock;
use PHPUnit\Framework\TestCase;

/**
 * The client gets an access token with its client ID over mutual TLS (operation "createToken"), keeps it
 * for its lifetime, and gets a new one before it expires and after the platform refused it.
 * Performance budget: one token request for each token lifetime, not one for each call.
 */
final class TokenRenewalTest extends TestCase
{
    public function testManyCallsInOneTokenLifetimeNeedOneTokenRequest(): void
    {
        $platform = new FakePlatform(tokenLifetime: 3600);
        $clock = new TestClock();
        $plugins = Sdk::client($platform, $clock)->plugins();

        for ($call = 0; $call < 100; $call++) {
            $platform->willAnswer(200, Fixtures::plugin());
            $plugins->get(Fixtures::PLUGIN_ID);
            $clock->pass(30);
        }

        self::assertSame(1, $platform->tokenRequests);
        self::assertSame(['token-1'], array_values(array_unique($platform->tokens())));
    }

    public function testTokenRequestNamesTheClientAndTheGrant(): void
    {
        $platform = (new FakePlatform())->willAnswer(200, Fixtures::plugin());

        Sdk::client($platform)->plugins()->get(Fixtures::PLUGIN_ID);

        $request = $platform->sentTokenRequests[0];
        self::assertSame(['POST', '/v1/oauth/token'], [$request->getMethod(), $request->getUri()->getPath()]);
        self::assertSame('application/x-www-form-urlencoded', $request->getHeaderLine('Content-Type'));
        parse_str((string) $request->getBody(), $form);
        self::assertSame(['grant_type' => 'client_credentials', 'client_id' => 'erp'], $form);
    }

    public function testClientGetsANewTokenBeforeTheOldOneExpires(): void
    {
        $platform = new FakePlatform(tokenLifetime: 300);
        $clock = new TestClock();
        $plugins = Sdk::client($platform, $clock)->plugins();
        $platform->willAnswer(200, Fixtures::plugin())->willAnswer(200, Fixtures::plugin());
        $platform->willAnswer(200, Fixtures::plugin());

        $plugins->get(Fixtures::PLUGIN_ID);
        $clock->pass(260);
        $plugins->get(Fixtures::PLUGIN_ID);
        $clock->pass(20);
        $plugins->get(Fixtures::PLUGIN_ID);

        self::assertSame(['token-1', 'token-1', 'token-2'], $platform->tokens(), '30 seconds before the end.');
    }

    /**
     * The platform refuses a token before its end when the plugin of the client was disabled and enabled
     * again, or when a node lost the token. The client asks for a new token and sends the call one more time.
     */
    public function testRefusedTokenIsReplacedAndTheCallIsSentAgainOneTime(): void
    {
        $platform = (new FakePlatform())
            ->willAnswer(401, Fixtures::problem(401, 'Unauthorized'), 'application/problem+json')
            ->willAnswer(200, Fixtures::plugin());

        $plugin = Sdk::client($platform)->plugins()->get(Fixtures::PLUGIN_ID);

        self::assertSame(Fixtures::PLUGIN_ID, $plugin->id);
        self::assertSame(['token-1', 'token-2'], $platform->tokens());
    }

    public function testSecondRefusalIsAnError(): void
    {
        $platform = (new FakePlatform())
            ->willAnswer(401, Fixtures::problem(401, 'Unauthorized'), 'application/problem+json')
            ->willAnswer(401, Fixtures::problem(401, 'Unauthorized'), 'application/problem+json');

        try {
            Sdk::client($platform)->plugins()->get(Fixtures::PLUGIN_ID);
            self::fail('The client must report the refusal.');
        } catch (ApiProblem $problem) {
            self::assertSame(401, $problem->status);
        }
        self::assertCount(2, $platform->requests);
    }

    /**
     * A change of state is not sent again with a new token by the rule for a safe method; it is sent again
     * after a 401, because the platform did nothing for a request that it did not authenticate.
     */
    public function testRefusedTokenIsAlsoReplacedForAStateChange(): void
    {
        $platform = (new FakePlatform())
            ->willAnswer(401, Fixtures::problem(401, 'Unauthorized'), 'application/problem+json')
            ->willAnswer(200, Fixtures::plugin(['state' => 'enabled']));

        Sdk::client($platform)->plugins()->enable(Fixtures::PLUGIN_ID);

        self::assertSame(['token-1', 'token-2'], $platform->tokens());
    }

    public function testHealthNeedsNoToken(): void
    {
        $platform = (new FakePlatform())->willAnswer(200, ['status' => 'healthy']);

        Sdk::client($platform)->health();

        self::assertSame(0, $platform->tokenRequests);
        self::assertFalse($platform->requests[0]->hasHeader('Authorization'));
    }
}
