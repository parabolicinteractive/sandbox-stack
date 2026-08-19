<?php

namespace Database\Factories;

use App\Domain\Orders\Models\Order;
use App\Domain\Orders\Models\OrderLine;
use App\Domain\Orders\Models\Widget;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OrderLine>
 */
class OrderLineFactory extends Factory
{
    protected $model = OrderLine::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            // Each relation defaults to a fresh parent; tests that care pass
            // an explicit id and the factory never creates the extra row.
            'order_id' => Order::factory(),
            'widget_id' => Widget::factory(),
            'quantity' => fake()->numberBetween(1, 10),
            'unit_price_cents' => fake()->numberBetween(100, 100_000),
        ];
    }
}
