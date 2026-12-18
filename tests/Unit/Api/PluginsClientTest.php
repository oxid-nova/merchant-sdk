<?php

declare(strict_types=1);

namespace OxidNova\MerchantSdk\Tests\Unit\Api;

use OxidNova\MerchantSdk\Api\Plugin;
use OxidNova\MerchantSdk\Api\PluginState;
use OxidNova\MerchantSdk\Api\Registration;
use OxidNova\MerchantSdk\Tests\Support\Contract;
use OxidNova\MerchantSdk\Tests\Support\FakePlatform;
use OxidNova\MerchantSdk\Tests\Support\Fixtures;
use OxidNova\MerchantSdk\Tests\Support\Sdk;
use PHPUnit\Framework\TestCase;

/**
 * Contract test of the typed client for the plugin registry: each request agrees with the OpenAPI file
 * "merchant-api.v1.yaml", and the client reads an answer that agrees with it.
 */
final class PluginsClientTest extends TestCase
{
    public function testClientListsThePlugins(): void
    {
        $answer = ['data' => [Fixtures::plugin(), Fixtures::plugin(['id' => 'b', 'state' => 'enabled'])]];
        self::assertSame('', Contract::responseErrors('listPlugins', 200, $answer));
        $platform = (new FakePlatform())->willAnswer(200, $answer);

        $plugins = Sdk::client($platform)->plugins()->all();

        self::assertSame(['GET', '/v1/plugins'], self::sent($platform));
        self::assertSame('Bearer token-1', $platform->requests[0]->getHeaderLine('Authorization'));
        self::assertCount(2, $plugins);
        self::assertSame(
            ['acme/erp-connector', '1.3.0', PluginState::Installed, '/platform/events/acme/erp-connector'],
            [$plugins[0]->name, $plugins[0]->version, $plugins[0]->state, $plugins[0]->eventsEndpoint],
        );
        self::assertSame(PluginState::Enabled, $plugins[1]->state);
    }

    public function testClientRegistersAPlugin(): void
    {
        self::assertSame('', Contract::responseErrors('registerPlugin', 201, Fixtures::plugin()));
        $platform = (new FakePlatform())->willAnswer(201, Fixtures::plugin());
        $registration = new Registration(
            'acme/erp-connector',
            '1.3.0',
            'https://merchant.internal:8443',
            '/platform/events/acme/erp-connector',
            ['api' => 'v1', 'events' => ['order.created@1']],
        );

        $plugin = Sdk::client($platform)->plugins()->register($registration);

        self::assertSame(['POST', '/v1/plugins'], self::sent($platform));
        self::assertSame('application/json', $platform->requests[0]->getHeaderLine('Content-Type'));
        self::assertSame('', Contract::requestErrors('registerPlugin', $platform->requests[0]));
        self::assertSame([Fixtures::PLUGIN_ID, PluginState::Installed], [$plugin->id, $plugin->state]);
    }

    public function testRegistrationWithoutEventsSendsNoPathForThem(): void
    {
        $platform = (new FakePlatform())->willAnswer(201, Fixtures::plugin());
        $registration = new Registration('acme/tool', '1.0.0', 'https://merchant.internal:8443', null, ['api' => 'v1']);

        Sdk::client($platform)->plugins()->register($registration);

        self::assertSame('', Contract::requestErrors('registerPlugin', $platform->requests[0]));
        self::assertStringNotContainsString('events_endpoint', (string) $platform->requests[0]->getBody());
    }

    public function testClientReadsOnePluginWithItsWaitingEvents(): void
    {
        $answer = Fixtures::plugin(['state' => 'disabled', 'queued_events' => 3]);
        self::assertSame('', Contract::responseErrors('getPlugin', 200, $answer));
        $platform = (new FakePlatform())->willAnswer(200, $answer);

        $plugin = Sdk::client($platform)->plugins()->get(Fixtures::PLUGIN_ID);

        self::assertSame(['GET', '/v1/plugins/' . Fixtures::PLUGIN_ID], self::sent($platform));
        self::assertSame([PluginState::Disabled, 3], [$plugin->state, $plugin->queuedEvents]);
    }

    public function testClientEnablesAndDisablesAPlugin(): void
    {
        $platform = (new FakePlatform())
            ->willAnswer(200, Fixtures::plugin(['state' => 'enabled']))
            ->willAnswer(200, Fixtures::plugin(['state' => 'disabled']));
        $plugins = Sdk::client($platform)->plugins();

        $enabled = $plugins->enable(Fixtures::PLUGIN_ID);
        $disabled = $plugins->disable(Fixtures::PLUGIN_ID);

        self::assertSame(['POST', '/v1/plugins/' . Fixtures::PLUGIN_ID . '/enable'], self::sent($platform, 0));
        self::assertSame(['POST', '/v1/plugins/' . Fixtures::PLUGIN_ID . '/disable'], self::sent($platform, 1));
        self::assertSame([PluginState::Enabled, PluginState::Disabled], [$enabled->state, $disabled->state]);
    }

    public function testClientUninstallsAPlugin(): void
    {
        $platform = (new FakePlatform())->willAnswer(204);

        Sdk::client($platform)->plugins()->uninstall(Fixtures::PLUGIN_ID);

        self::assertSame(['DELETE', '/v1/plugins/' . Fixtures::PLUGIN_ID], self::sent($platform));
    }

    /**
     * The platform can add a field to an answer in a minor version. The client reads the answer still.
     */
    public function testClientIgnoresAFieldThatItDoesNotKnow(): void
    {
        $platform = (new FakePlatform())->willAnswer(200, Fixtures::plugin(['new_field' => ['a' => 1]]));

        $plugin = Sdk::client($platform)->plugins()->get(Fixtures::PLUGIN_ID);

        self::assertInstanceOf(Plugin::class, $plugin);
    }

    /**
     * An ID is a part of the path. A character with a meaning in a URL does not change the path.
     */
    public function testPluginIdIsEncodedInThePath(): void
    {
        $platform = (new FakePlatform())->willAnswer(200, Fixtures::plugin());

        Sdk::client($platform)->plugins()->get('a/../b?c');

        self::assertSame('/v1/plugins/a%2F..%2Fb%3Fc', $platform->requests[0]->getUri()->getPath());
        self::assertSame('', $platform->requests[0]->getUri()->getQuery());
    }

    /**
     * @return array{string, string} method and path of a request
     */
    private static function sent(FakePlatform $platform, int $position = 0): array
    {
        $request = $platform->requests[$position];

        return [$request->getMethod(), $request->getUri()->getPath()];
    }
}
