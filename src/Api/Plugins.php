<?php

declare(strict_types=1);

namespace OxidNova\MerchantSdk\Api;

use OxidNova\MerchantSdk\Http\Transport;

/**
 * The plugin registry of the platform. Reading needs the scope "plugins:read"; each other call needs
 * "plugins:write", which the client of a merchant module never has: it is for the operator.
 *
 * @api The caller is the merchant application.
 */
final readonly class Plugins
{
    public function __construct(private Transport $transport)
    {
    }

    /**
     * @return list<Plugin>
     */
    public function all(): array
    {
        $answer = new Answer($this->transport->call('listPlugins'), 'plugin list');
        $plugins = [];
        foreach ($answer->optionalList('data') as $fields) {
            $plugins[] = Plugin::fromAnswer(is_array($fields) ? $fields : []);
        }

        return $plugins;
    }

    /**
     * The state after this call is "installed".
     */
    public function register(Registration $registration): Plugin
    {
        return Plugin::fromAnswer($this->transport->call('registerPlugin', [], $registration->body()));
    }

    public function get(string $pluginId): Plugin
    {
        return Plugin::fromAnswer($this->transport->call('getPlugin', ['pluginId' => $pluginId]));
    }

    public function enable(string $pluginId): Plugin
    {
        return Plugin::fromAnswer($this->transport->call('enablePlugin', ['pluginId' => $pluginId]));
    }

    public function disable(string $pluginId): Plugin
    {
        return Plugin::fromAnswer($this->transport->call('disablePlugin', ['pluginId' => $pluginId]));
    }

    public function uninstall(string $pluginId): void
    {
        $this->transport->call('uninstallPlugin', ['pluginId' => $pluginId]);
    }
}
