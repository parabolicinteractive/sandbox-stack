<?php

namespace App\Application\Jobs;

use App\Application\Mail\OrderConfirmation;
use App\Domain\Orders\Models\Order;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

/**
 * The side effect. ShouldQueue pushes this onto Redis, where the separate
 * `horizon` container picks it up — the request that placed the order has
 * already returned by the time this runs. That gap is the whole point of
 * the demo: watch the POST return in ~40ms, then watch Horizon light up.
 *
 * Jobs do work; they make no decisions. If this fails, the order stands —
 * Horizon retries the email, and no retry can un-place an order.
 */
class SendOrderConfirmation implements ShouldQueue
{
    use Queueable;

    // Only the order's id is serialized into the queue payload
    // (SerializesModels, via Queueable); the model is re-fetched fresh when
    // the job runs, so the email reflects the order as it is NOW, not a
    // stale copy from placement time.
    public function __construct(
        public Order $order,
    ) {}

    public function handle(): void
    {
        Mail::to($this->order->customer_email)
            ->send(new OrderConfirmation($this->order));
    }
}
