<?php

declare(strict_types=1);

namespace OxidNova\MerchantSdk\Api;

use OxidNova\MerchantSdk\Problem\UnexpectedAnswer;

/**
 * A plugin in the registry of the platform (schema "Plugin" of the contract).
 *
 * @api The caller is the merchant application.
 */
final readonly class Plugin
{
    /**
     * @param array<array-key, mixed> $manifest
     * @param int|null $queuedEvents the events that wait for this plugin; only in the answer of "getPlugin"
     */
    private function __construct(
        public string $id,
        public string $name,
        public string $version,
        public PluginState $state,
        public ?string $baseUrl,
        public ?string $eventsEndpoint,
        public array $manifest,
        public ?int $queuedEvents,
    ) {
    }

    /**
     * @param array<array-key, mixed> $fields
     */
    public static function fromAnswer(array $fields): self
    {
        $answer = new Answer($fields, 'plugin');
        $state = PluginState::tryFrom($answer->text('state')) ?? throw UnexpectedAnswer::without('plugin', 'state');

        return new self(
            $answer->text('id'),
            $answer->text('name'),
            $answer->text('version'),
            $state,
            $answer->optionalText('base_url'),
            $answer->optionalText('events_endpoint'),
            $answer->optionalList('manifest'),
            $answer->optionalNumber('queued_events'),
        );
    }
}
