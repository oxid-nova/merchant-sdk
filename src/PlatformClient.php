<?php

declare(strict_types=1);

namespace OxidNova\MerchantSdk;

use Nyholm\Psr7\Factory\Psr17Factory;
use OxidNova\MerchantSdk\Api\Health;
use OxidNova\MerchantSdk\Api\Plugins;
use OxidNova\MerchantSdk\Auth\AccessTokens;
use OxidNova\MerchantSdk\Http\Transport;
use Symfony\Component\HttpClient\HttpClient;
use Symfony\Component\HttpClient\Psr18Client;

/**
 * The typed client for version 1 of the public API of the platform (contract file "merchant-api.v1.yaml").
 * It has the operations that the platform implements; see Api\Operations.
 *
 * @api The caller is the merchant application.
 */
final readonly class PlatformClient
{
    /** Seconds without a byte from the platform after which a call fails. Provisional (sprint 08). */
    private const float IDLE_TIMEOUT = 10.0;

    /** Seconds after which a call fails in each case. Provisional (sprint 08). */
    private const float CALL_TIMEOUT = 30.0;

    public function __construct(private Transport $transport)
    {
    }

    /**
     * The client with the default HTTP layer (symfony/http-client) and mutual TLS. An application with its
     * own PSR-18 client builds Auth\AccessTokens and Http\Transport itself.
     */
    public static function connect(Configuration $configuration): self
    {
        $factory = new Psr17Factory();
        $http = new Psr18Client(HttpClient::create([
            'local_cert' => $configuration->certificate,
            'local_pk' => $configuration->key,
            'cafile' => $configuration->authority,
            'timeout' => self::IDLE_TIMEOUT,
            'max_duration' => self::CALL_TIMEOUT,
        ]), $factory, $factory);
        $tokens = new AccessTokens(
            $http,
            $factory,
            $factory,
            new SystemClock(),
            $configuration->apiUrl,
            $configuration->clientId,
        );

        return new self(new Transport($http, $factory, $factory, $tokens, $configuration->apiUrl));
    }

    public function plugins(): Plugins
    {
        return new Plugins($this->transport);
    }

    /**
     * The platform serves this operation without a token. On the port with mutual TLS it needs the
     * certificate still.
     */
    public function health(): Health
    {
        return Health::fromAnswer($this->transport->call('getHealth'));
    }
}
