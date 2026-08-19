<?php

namespace Database\Factories;

use App\Domain\Orders\Models\Order;
use App\Domain\Orders\Models\OrderStatus;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    protected $model = Order::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'status' => OrderStatus::Placed,
            'customer_email' => fake()->safeEmail(),
        ];
    }

    /** @api test-only entrypoint — see WidgetFactory::outOfStock() */
    public function draft(): static
    {
        return $this->state(fn (): array => ['status' => OrderStatus::Draft]);
    }

    /** @api test-only entrypoint — see WidgetFactory::outOfStock() */
    public function fulfilled(): static
    {
        return $this->state(fn (): array => ['status' => OrderStatus::Fulfilled]);
    }
}
