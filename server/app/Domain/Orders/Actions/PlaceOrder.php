<?php

namespace App\Domain\Orders\Actions;

use App\Domain\Orders\DataTransferObjects\PlaceOrderData;
use App\Domain\Orders\Events\OrderPlaced;
use App\Domain\Orders\Exceptions\InsufficientStock;
use App\Domain\Orders\Models\Order;
use App\Domain\Orders\Models\OrderStatus;
use App\Domain\Orders\Models\Widget;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;

/**
 * The one way an order comes into existence.
 *
 * House rule in action: this class DECIDES, synchronously and
 * deterministically — same input, same database state, same outcome.
 * It ends by announcing a fact (OrderPlaced); everything slow or fallible
 * (email, webhooks, analytics) hangs off that event as a queued side
 * effect and can never change the decision.
 */
class PlaceOrder
{
    /**
     * @throws InsufficientStock when any requested widget cannot cover its line
     */
    public function handle(PlaceOrderData $data): Order
    {
        // Everything inside the closure commits together or not at all.
        // A failure after the order row but before the stock decrement
        // would otherwise leave a phantom order holding no inventory.
        $order = DB::transaction(function () use ($data): Order {
            $widgetIds = array_map(
                fn ($line): int => $line->widgetId,
                $data->lines,
            );

            // lockForUpdate() serializes concurrent placements of the same
            // widgets: two requests racing for the last unit both read the
            // same row, but the second waits for the first to commit and
            // then sees the decremented stock. sqlite (the test driver)
            // ignores the lock — its writes are serialized anyway — while
            // Postgres in the containers gets a real FOR UPDATE.
            $widgets = Widget::query()
                ->whereIn('id', $widgetIds)
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            // Validate EVERY line before touching anything, collecting all
            // shortages. Failing on the first one would send the customer
            // through a fix-retry-fix loop, one shortage per attempt.
            $shortages = [];

            /** @var array<int, Widget> $resolved */
            $resolved = [];

            foreach ($data->lines as $line) {
                $widget = $widgets->get($line->widgetId)
                    ?? throw (new ModelNotFoundException)->setModel(Widget::class, [$line->widgetId]);

                $resolved[$line->widgetId] = $widget;

                if ($widget->stock < $line->quantity) {
                    $shortages[] = ['widget' => $widget, 'requested' => $line->quantity];
                }
            }

            if ($shortages !== []) {
                // Throwing inside DB::transaction rolls everything back.
                throw InsufficientStock::for($shortages);
            }

            $order = Order::create([
                'status' => OrderStatus::Placed,
                'customer_email' => $data->customerEmail,
            ]);

            foreach ($data->lines as $line) {
                // Resolved above, where a missing id already threw.
                $widget = $resolved[$line->widgetId];

                $order->lines()->create([
                    'widget_id' => $widget->id,
                    'quantity' => $line->quantity,
                    // Snapshot, not reference — see the order_lines migration.
                    'unit_price_cents' => $widget->price_cents,
                ]);

                $widget->decrement('stock', $line->quantity);
            }

            return $order;
        });

        // Announced AFTER the commit, never inside the transaction: a
        // listener must never observe (or queue work about) an order that
        // could still roll back. Plain `event(new ...)` over the magic
        // `OrderPlaced::dispatch(...)` so the constructor call is visible
        // to static analysis (and to readers).
        event(new OrderPlaced($order));

        return $order;
    }
}
