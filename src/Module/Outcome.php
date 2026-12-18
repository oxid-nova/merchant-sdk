<?php

declare(strict_types=1);

namespace OxidNova\MerchantSdk\Module;

/**
 * What the registration did for one merchant module.
 *
 * @api The caller is the merchant application.
 */
enum Outcome: string
{
    case Registered = 'registered';
    case Unchanged = 'unchanged';

    /**
     * The platform has the plugin with another version, another address of the application or another
     * path for the events. Nothing was changed.
     */
    case Differs = 'differs';
}
