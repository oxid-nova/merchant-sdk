<?php

declare(strict_types=1);

namespace OxidNova\MerchantSdk;

/**
 * The connection of the merchant application to the platform: the address of the public API, the client ID
 * and the files for mutual TLS. Each value is required; there is no default.
 *
 * @api The caller is the merchant application.
 */
final readonly class Configuration
{
    private function __construct(
        public string $apiUrl,
        public string $clientId,
        public string $certificate,
        public string $key,
        public string $authority,
    ) {
    }

    /**
     * @param array<array-key, mixed> $environment the environment of the process, for example getenv()
     */
    public static function fromEnvironment(array $environment): self
    {
        $apiUrl = rtrim(self::value($environment, 'PLATFORM_API_URL'), '/');
        if (!str_starts_with($apiUrl, 'https://')) {
            throw InvalidConfiguration::notHttps('PLATFORM_API_URL');
        }

        return new self(
            $apiUrl,
            self::value($environment, 'PLATFORM_CLIENT_ID'),
            self::value($environment, 'PLATFORM_CLIENT_CERTIFICATE'),
            self::value($environment, 'PLATFORM_CLIENT_KEY'),
            self::value($environment, 'PLATFORM_CA_CERTIFICATE'),
        );
    }

    /**
     * @param array<array-key, mixed> $environment
     */
    public static function value(array $environment, string $variable): string
    {
        $value = $environment[$variable] ?? null;
        if (!is_string($value) || $value === '') {
            throw InvalidConfiguration::missing($variable);
        }

        return $value;
    }
}
