<?php

namespace App\Application\Listeners;

use App\Application\Jobs\SendOrderConfirmation;
use App\Domain\Orders\Events\OrderPlaced;

/**
 * Glue between a domain fact and its side effect. Deliberately boring:
 * a listener's only job is to translate "this happened" into "queue that".
 * Business logic creeping in here is the smell to watch for — it belongs
 * in the action (if it is a decision) or the job (if it is work).
 *
 * Registered explicitly in AppServiceProvider::boot() rather than via
 * event auto-discovery: this class lives in App\Application\Listeners, not
 * the app/Listeners directory the scanner watches, and an explicit line is
 * greppable when someone asks "what reacts to OrderPlaced?".
 */
class QueueOrderConfirmation
{
    public function handle(OrderPlaced $event): void
    {
        SendOrderConfirmation::dispatch($event->order);
    }
}
