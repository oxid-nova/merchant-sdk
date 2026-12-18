<?php

declare(strict_types=1);

namespace OxidNova\MerchantSdk\Module;

use OxidNova\MerchantSdk\Api\Plugin;
use OxidNova\MerchantSdk\Api\Plugins;
use OxidNova\MerchantSdk\Api\Registration;
use OxidNova\MerchantSdk\Event\EventEndpoint;

/**
 * Registers the merchant modules of the application as plugins of the platform. It can run at each
 * deployment: a module that the platform has with the same version is not changed. The public API has no
 * operation that changes a registered plugin, so a module whose version, address or path for the events
 * differs is reported and not changed. The manifest is not compared.
 * The client needs the scope "plugins:write" (the client of the operator).
 *
 * @api The caller is the merchant application.
 */
final readonly class Registrar
{
    /**
     * @param string $baseUrl the private address of the merchant application, with "https"
     */
    public function __construct(private Plugins $plugins, private string $baseUrl)
    {
    }

    /**
     * @param list<Module> $modules
     *
     * @return list<Result> one result for each module, in the same order
     */
    public function register(array $modules): array
    {
        $registered = [];
        foreach ($this->plugins->all() as $plugin) {
            $registered[$plugin->name] = $plugin;
        }

        return array_map(
            fn (Module $module): Result => $this->result($module, $registered[$module->name] ?? null),
            $modules,
        );
    }

    private function result(Module $module, ?Plugin $registered): Result
    {
        $eventsEndpoint = $module->hasEvents() ? EventEndpoint::pathOf($module->name) : null;
        if ($registered === null) {
            $plugin = $this->plugins->register(
                new Registration($module->name, $module->version, $this->baseUrl, $eventsEndpoint, $module->manifest),
            );

            return new Result($module->name, Outcome::Registered, $plugin->id, $plugin->version);
        }
        $wanted = [$module->version, $this->baseUrl, $eventsEndpoint];
        $same = $wanted === [$registered->version, $registered->baseUrl, $registered->eventsEndpoint];
        $outcome = $same ? Outcome::Unchanged : Outcome::Differs;

        return new Result($module->name, $outcome, $registered->id, $registered->version);
    }
}
