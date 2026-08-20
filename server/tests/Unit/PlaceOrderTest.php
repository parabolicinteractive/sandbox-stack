<?php

use App\Domain\Orders\Actions\PlaceOrder;
use App\Domain\Orders\DataTransferObjects\OrderLineData;
use App\Domain\Orders\DataTransferObjects\PlaceOrderData;
use App\Domain\Orders\Events\OrderPlaced;
use App\Domain\Orders\Exceptions\InsufficientStock;
use App\Domain\Orders\Models\Order;
use App\Domain\Orders\Models\OrderStatus;
use App\Domain\Orders\Models\Widget;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

// tests/Unit defaults to plain PHPUnit (see tests/Pest.php). This file opts
// back in to the framework because the unit under test — the PlaceOrder
// action — persists Eloquent models. The trade is explicit and local: we
// test the action directly, with no HTTP layer in the way, but we do pay
// for an application boot.
uses(TestCase::class, RefreshDatabase::class);

it('places an order, snapshots prices, and decrements stock', function (): void {
    Event::fake();

    $sprocket = Widget::factory()->create(['price_cents' => 500, 'stock' => 10]);
    $flange = Widget::factory()->create(['price_cents' => 1200, 'stock' => 4]);

    $order = (new PlaceOrder)->handle(new PlaceOrderData(
        customerEmail: 'buyer@example.com',
        lines: [
            new OrderLineData(widgetId: $sprocket->id, quantity: 3),
            new OrderLineData(widgetId: $flange->id, quantity: 4),
        ],
    ));

    expect($order)->toBeInstanceOf(Order::class)
        ->and($order->status)->toBe(OrderStatus::Placed)
        ->and($order->customer_email)->toBe('buyer@example.com')
        ->and($order->lines)->toHaveCount(2);

    // Prices were copied from the widgets at placement time.
    expect($order->lines->firstWhere('widget_id', $sprocket->id)?->unit_price_cents)->toBe(500)
        ->and($order->lines->firstWhere('widget_id', $flange->id)?->unit_price_cents)->toBe(1200);

    // Stock was decremented, down to zero but never below.
    expect($sprocket->refresh()->stock)->toBe(7)
        ->and($flange->refresh()->stock)->toBe(0);
});

it('announces the fact with an OrderPlaced event', function (): void {
    Event::fake();

    $widget = Widget::factory()->create(['stock' => 5]);

    $order = (new PlaceOrder)->handle(new PlaceOrderData(
        customerEmail: 'buyer@example.com',
        lines: [new OrderLineData(widgetId: $widget->id, quantity: 1)],
    ));

    // Past tense matters: the event reports something that already happened.
    // Listeners cannot veto it — the decision was the action's alone.
    Event::assertDispatched(
        OrderPlaced::class,
        fn (OrderPlaced $event): bool => $event->order->is($order),
    );
});

it('refuses the whole order when any widget lacks stock', function (): void {
    Event::fake();

    $plenty = Widget::factory()->create(['stock' => 100]);
    $scarce = Widget::factory()->create(['name' => 'Rare Gizmo', 'stock' => 2]);

    $attempt = fn (): Order => (new PlaceOrder)->handle(new PlaceOrderData(
        customerEmail: 'buyer@example.com',
        lines: [
            new OrderLineData(widgetId: $plenty->id, quantity: 1),
            new OrderLineData(widgetId: $scarce->id, quantity: 3),
        ],
    ));

    // The exception names the widget that failed, so the caller can tell
    // the customer WHICH item to fix instead of shrugging with a 500.
    expect($attempt)->toThrow(
        InsufficientStock::class,
        'Rare Gizmo',
    );

    // All-or-nothing: no half-created order, no stock touched, no event.
    expect(Order::count())->toBe(0)
        ->and($plenty->refresh()->stock)->toBe(100)
        ->and($scarce->refresh()->stock)->toBe(2);
    Event::assertNotDispatched(OrderPlaced::class);
});
