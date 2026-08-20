<?php

namespace Database\Factories;

use App\Domain\Orders\Models\Widget;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Widget>
 */
class WidgetFactory extends Factory
{
    protected $model = Widget::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->words(2, true),
            // 'WID-' + zero-padded number keeps SKUs unique per test run
            // without colliding the way random words eventually would.
            'sku' => sprintf('WID-%04d', fake()->unique()->numberBetween(1, 9999)),
            'price_cents' => fake()->numberBetween(100, 100_000),
            'stock' => fake()->numberBetween(0, 500),
        ];
    }

    /**
     * Named state instead of ['stock' => 0] scattered through tests: the
     * test reads as intent ("a widget that is out of stock"), and if the
     * meaning of "out of stock" ever changes, it changes in one place.
     *
     * @api Factory states are entrypoints for tests, which the dead-code
     *      detector deliberately does not scan — this tag is how it is
     *      told "used from outside the analysed paths".
     */
    public function outOfStock(): static
    {
        return $this->state(fn (): array => ['stock' => 0]);
    }
}
