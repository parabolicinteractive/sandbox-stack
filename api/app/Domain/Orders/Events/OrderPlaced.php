<?php

namespace App\Domain\Orders\Events;

use App\Domain\Orders\Models\Order;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * The fact that an order was placed. Past tense on purpose — house rule:
 * actions decide, events announce facts, jobs do side effects. By the time
 * this fires the decision is made and committed; listeners react, they do
 * not vote.
 *
 * SerializesModels matters even on a synchronous event: if a listener
 * queues work that carries this event along, only the order's id rides the
 * queue payload, and the model is re-fetched fresh when the job runs.
 */
class OrderPlaced
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public Order $order,
    ) {}
}
