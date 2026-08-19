<?php

use App\Domain\Orders\Models\Order;
use App\Domain\Orders\Models\OrderLine;
use App\Domain\Orders\Models\OrderStatus;
use App\Domain\Orders\Models\Widget;

// These tests pin down the shape of the sample domain: three tables, three
// factories, and the relationships the rest of the suite leans on. They were
// written BEFORE the migrations existed — the failing run told us exactly
// what to build next. That is the whole TDD loop in miniature.

it('creates widgets with the factory', function (): void {
    $widget = Widget::factory()->create([
        'name' => 'Anodized Sprocket',
        'sku' => 'WID-0001',
        'price_cents' => 1250,
        'stock' => 40,
    ]);

    expect($widget->refresh())
        ->name->toBe('Anodized Sprocket')
        ->sku->toBe('WID-0001')
        ->price_cents->toBe(1250)
        ->stock->toBe(40);
});

it('creates orders with a status cast to the OrderStatus enum', function (): void {
    $order = Order::factory()->create(['status' => OrderStatus::Draft]);

    // The column stores a plain string (draft|placed|fulfilled); the model
    // casts it to a backed enum so a typo like 'plased' cannot exist in code.
    expect($order->refresh()->status)->toBe(OrderStatus::Draft)
        ->and($order->customer_email)->toBeString();
});

it('relates orders to lines and lines to widgets', function (): void {
    $order = Order::factory()->create();
    $widget = Widget::factory()->create();

    $line = OrderLine::factory()->create([
        'order_id' => $order->id,
        'widget_id' => $widget->id,
        'quantity' => 3,
        'unit_price_cents' => 999,
    ]);

    expect($order->lines)->toHaveCount(1)
        ->and($order->lines->first()->is($line))->toBeTrue()
        ->and($line->order->is($order))->toBeTrue()
        ->and($line->widget->is($widget))->toBeTrue();
});
