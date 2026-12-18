<?php

declare(strict_types=1);

namespace OxidNova\MerchantSdk\Api;

/**
 * The health of the platform (operation "getHealth").
 *
 * @api The caller is the merchant application.
 */
final readonly class Health
{
    private const string HEALTHY = 'healthy';

    /**
     * @param list<string> $apiVersions the versions of the public API that the platform serves
     */
    private function __construct(public string $status, public ?string $kernelVersion, public array $apiVersions)
    {
    }

    /**
     * @param array<array-key, mixed> $fields
     */
    public static function fromAnswer(array $fields): self
    {
        $answer = new Answer($fields, 'health');

        return new self(
            $answer->text('status'),
            $answer->optionalText('kernel_version'),
            $answer->optionalTexts('api_versions'),
        );
    }

    public function isHealthy(): bool
    {
        return $this->status === self::HEALTHY;
    }
}
