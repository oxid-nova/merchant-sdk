<?php

declare(strict_types=1);

namespace OxidNova\MerchantSdk\Tests\Unit\Module;

use OxidNova\MerchantSdk\Module\Module;
use OxidNova\MerchantSdk\Module\Outcome;
use OxidNova\MerchantSdk\Module\Registrar;
use OxidNova\MerchantSdk\Tests\Support\Contract;
use OxidNova\MerchantSdk\Tests\Support\FakePlatform;
use OxidNova\MerchantSdk\Tests\Support\Fixtures;
use OxidNova\MerchantSdk\Tests\Support\Sdk;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The merchant application registers its modules as plugins (architecture document, section 9.6). The
 * registration can run at each deployment: a module that is registered with the same version is not changed.
 */
final class RegisterModulesTest extends TestCase
{
    private const string BASE_URL = 'https://merchant.internal:8443';

    public function testModuleThatThePlatformDoesNotKnowIsRegistered(): void
    {
        $platform = (new FakePlatform())->willAnswer(200, ['data' => []])->willAnswer(201, Fixtures::plugin());
        $module = new Module('acme/erp-connector', '1.3.0', ['api' => 'v1', 'events' => ['order.created@1']]);

        $results = (new Registrar(Sdk::client($platform)->plugins(), self::BASE_URL))->register([$module]);

        self::assertSame([['acme/erp-connector', Outcome::Registered]], self::outcomes($results));
        $request = $platform->requests[1];
        self::assertSame('', Contract::requestErrors('registerPlugin', $request));
        $sent = (array) json_decode((string) $request->getBody(), true);
        self::assertSame(
            ['acme/erp-connector', '1.3.0', self::BASE_URL, '/platform/events/acme/erp-connector'],
            [$sent['name'], $sent['version'], $sent['base_url'], $sent['events_endpoint']],
        );
    }

    public function testModuleWithoutEventsIsRegisteredWithoutAPathForThem(): void
    {
        $platform = (new FakePlatform())->willAnswer(200, ['data' => []])->willAnswer(201, Fixtures::plugin());

        (new Registrar(Sdk::client($platform)->plugins(), self::BASE_URL))->register([
            new Module('acme/tool', '1.0.0', ['api' => 'v1']),
        ]);

        $sent = (array) json_decode((string) $platform->requests[1]->getBody(), true);
        self::assertArrayNotHasKey('events_endpoint', $sent);
    }

    public function testModuleThatIsRegisteredWithTheSameVersionIsNotChanged(): void
    {
        $platform = (new FakePlatform())->willAnswer(200, ['data' => [Fixtures::plugin(['state' => 'enabled'])]]);
        $module = new Module('acme/erp-connector', '1.3.0', ['api' => 'v1', 'events' => ['order.created@1']]);

        $results = (new Registrar(Sdk::client($platform)->plugins(), self::BASE_URL))->register([$module]);

        self::assertSame([['acme/erp-connector', Outcome::Unchanged]], self::outcomes($results));
        self::assertCount(1, $platform->requests, 'Only the read of the registry.');
    }

    /**
     * The public API has no operation that changes a registered plugin. The registration reports the
     * difference and changes nothing: the operator decides (uninstall, then register).
     */
    public function testModuleThatIsRegisteredWithAnotherVersionIsReportedAndNotChanged(): void
    {
        $platform = (new FakePlatform())->willAnswer(200, ['data' => [Fixtures::plugin(['version' => '1.2.0'])]]);
        $module = new Module('acme/erp-connector', '1.3.0', ['api' => 'v1', 'events' => ['order.created@1']]);

        $results = (new Registrar(Sdk::client($platform)->plugins(), self::BASE_URL))->register([$module]);

        self::assertSame([['acme/erp-connector', Outcome::Differs]], self::outcomes($results));
        self::assertSame('1.2.0', $results[0]->registeredVersion);
        self::assertCount(1, $platform->requests);
    }

    /**
     * A deployment that changed the address of the application must not look like "nothing to do": the
     * platform would send the events to the old address.
     */
    #[DataProvider('otherRegistrations')]
    public function testModuleThatIsRegisteredWithAnotherAddressIsReportedAndNotChanged(string $field, string $value): void
    {
        $platform = (new FakePlatform())->willAnswer(200, ['data' => [Fixtures::plugin([$field => $value])]]);
        $module = new Module('acme/erp-connector', '1.3.0', ['api' => 'v1', 'events' => ['order.created@1']]);

        $results = (new Registrar(Sdk::client($platform)->plugins(), self::BASE_URL))->register([$module]);

        self::assertSame([['acme/erp-connector', Outcome::Differs]], self::outcomes($results));
        self::assertCount(1, $platform->requests);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function otherRegistrations(): iterable
    {
        yield 'address of the application' => ['base_url', 'https://old.internal:8443'];
        yield 'path for the events' => ['events_endpoint', '/old/events'];
    }

    public function testRegistryIsReadOneTimeForAllModules(): void
    {
        $platform = (new FakePlatform())
            ->willAnswer(200, ['data' => []])
            ->willAnswer(201, Fixtures::plugin())
            ->willAnswer(201, Fixtures::plugin(['name' => 'acme/tool']));

        $results = (new Registrar(Sdk::client($platform)->plugins(), self::BASE_URL))->register([
            new Module('acme/erp-connector', '1.3.0', ['api' => 'v1']),
            new Module('acme/tool', '1.0.0', ['api' => 'v1']),
        ]);

        self::assertCount(2, $results);
        self::assertCount(3, $platform->requests);
    }

    /**
     * @param list<\OxidNova\MerchantSdk\Module\Result> $results
     *
     * @return list<array{string, Outcome}>
     */
    private static function outcomes(array $results): array
    {
        return array_map(static fn ($result): array => [$result->module, $result->outcome], $results);
    }
}
