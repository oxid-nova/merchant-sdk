<?php

declare(strict_types=1);

namespace OxidNova\MerchantSdk\Event;

/**
 * The code of a merchant module for one event type and version.
 *
 * @api A merchant module implements it.
 */
interface EventHandler
{
    /**
     * Called one time for each event ID. An exception means "not processed": the platform sends the event
     * again, and it sends no later event to the module before.
     */
    public function handle(Event $event): void;
}
