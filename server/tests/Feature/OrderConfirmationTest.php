<?php

use App\Application\Jobs\SendOrderConfirmation;
use App\Application\Mail\OrderConfirmation;
use App\Domain\Orders\Events\OrderPlaced;
use App\Domain\Orders\Models\Order;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;

// The async seam: OrderPlaced (a domain fact) -> QueueOrderConfirmation
// (an application listener) -> SendOrderConfirmation (a queued job) -> a
// Mailable. Each hop is tested with the framework fake for the NEXT hop,
// so every test stays fast and asserts exactly one link of the chain.

it('queues a confirmation job when an order is placed', function (): void {
    Queue::fake();

    $order = Order::factory()->create();

    // Fire the real event through the real listener registration — this is
    // what proves the AppServiceProvider wiring, not just the listener class.
    OrderPlaced::dispatch($order);

    Queue::assertPushed(
        SendOrderConfirmation::class,
        fn (SendOrderConfirmation $job): bool => $job->order->is($order),
    );
});

it('sends the confirmation mailable to the customer', function (): void {
    Mail::fake();

    $order = Order::factory()->create(['customer_email' => 'buyer@example.com']);

    // Run the job body directly — queue transport is Laravel's concern,
    // not ours. Its side effect is the thing under test here.
    (new SendOrderConfirmation($order))->handle();

    Mail::assertSent(
        OrderConfirmation::class,
        fn (OrderConfirmation $mail): bool => $mail->hasTo('buyer@example.com'),
    );
});

it('renders the order details into the confirmation mail', function (): void {
    $order = Order::factory()->create();

    $html = (new OrderConfirmation($order))->render();

    expect($html)->toContain((string) $order->id);
});
