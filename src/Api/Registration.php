<?php

declare(strict_types=1);

namespace OxidNova\MerchantSdk\Api;

/**
 * The request of the operation "registerPlugin".
 *
 * @api The caller is the merchant application.
 */
final readonly class Registration
{
    /**
     * @param string $baseUrl the private address of the merchant application, with "https"
     * @param string|null $eventsEndpoint the path that receives the events; required with events in the manifest
     * @param array<string, mixed> $manifest "extra.platform" of the merchant module
     */
    public function __construct(
        public string $name,
        public string $version,
        public string $baseUrl,
        public ?string $eventsEndpoint,
        public array $manifest,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function body(): array
    {
        $body = ['name' => $this->name, 'version' => $this->version, 'base_url' => $this->baseUrl];
        if ($this->eventsEndpoint !== null) {
            $body['events_endpoint'] = $this->eventsEndpoint;
        }

        return $body + ['manifest' => $this->manifest];
    }
}
