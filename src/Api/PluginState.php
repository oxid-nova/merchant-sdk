<?php

declare(strict_types=1);

namespace OxidNova\MerchantSdk\Api;

/**
 * The state of a plugin in the registry of the platform (architecture document, section 9.6.2).
 *
 * @api The caller is the merchant application.
 */
enum PluginState: string
{
    case Installed = 'installed';
    case Enabled = 'enabled';
    case Disabled = 'disabled';
}
