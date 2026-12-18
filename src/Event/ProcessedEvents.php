<?php

declare(strict_types=1);

namespace OxidNova\MerchantSdk\Event;

use Closure;

/**
 * Remembers which event a merchant module processed. Delivery is at-least-once: an event can arrive two
 * times, and the module processes it one time (replay protection by event ID).
 *
 * @api The merchant application can implement it for its own store.
 */
interface ProcessedEvents
{
    /**
     * Runs the work when the module did not process the event before, and remembers the event when the
     * work ended without an exception. An exception of the work reaches the caller, and the event is not
     * remembered.
     *
     * @param Closure(): void $work
     *
     * @return bool false when the module processed the event before; the work did not run then
     */
    public function once(string $module, string $eventId, Closure $work): bool;
}
