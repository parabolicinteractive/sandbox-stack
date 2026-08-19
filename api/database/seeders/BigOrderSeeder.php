<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Volume for Exercise 04: ~200 widgets, ~50,000 orders, ~500,000 order
 * lines. Enough rows that `OFFSET 490000` visibly hurts and an N+1 on
 * order lines becomes a wall of queries in Debugbar.
 *
 * Run it deliberately (it is NOT wired into DatabaseSeeder):
 *
 *     php artisan db:seed --class=BigOrderSeeder
 *
 * Everything here is raw DB::table()->insert() in 1,000-row chunks. At
 * this volume Eloquent is the wrong tool: half a million Model::create()
 * calls means half a million INSERT statements plus model hydration and
 * event dispatch per row — minutes of overhead to generate data no event
 * listener should react to anyway. Bulk inserts do it in seconds, and the
 * silence of model events here is a feature: seeding is not "placing
 * orders", so no confirmation emails belong on the queue.
 */
class BigOrderSeeder extends Seeder
{
    private const int WIDGET_COUNT = 200;

    private const int ORDER_COUNT = 50_000;

    /** Lines per order cycle through 5..15 (average 10) => ~500k lines. */
    private const int CHUNK_SIZE = 1_000;

    public function run(): void
    {
        // sqlite (the test driver) would technically survive this, but the
        // exercise is about Postgres query plans — OFFSET costs and index
        // seeks. Seeding half a million rows into :memory: teaches nothing
        // and stalls the suite, so decline politely instead.
        if (DB::connection()->getDriverName() === 'sqlite') {
            $this->command->warn(
                'BigOrderSeeder skipped: the sqlite driver is for tests. '
                .'Run it against Postgres (the db container) to do Exercise 04.',
            );

            return;
        }

        $this->seedWidgets();
        $this->seedOrdersAndLines();

        $this->command->info('BigOrderSeeder done.');
    }

    private function seedWidgets(): void
    {
        $now = now()->toDateTimeString();

        $widgets = [];

        for ($i = 1; $i <= self::WIDGET_COUNT; $i++) {
            $widgets[] = [
                'name' => "Widget {$i}",
                'sku' => sprintf('WID-%04d', $i),
                'price_cents' => 100 + ($i * 37) % 9_900,
                // Deep stock: the seeded catalog should never make the
                // POST endpoint 422 during pagination demos.
                'stock' => 100_000,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        DB::table('widgets')->insert($widgets);

        $this->command->info(sprintf('Widgets: %d inserted.', self::WIDGET_COUNT));
    }

    private function seedOrdersAndLines(): void
    {
        $now = now();

        // Ids are assumed contiguous from here: safe because a seeder runs
        // single-session with no concurrent writers bumping the sequence.
        // That assumption is what lets us build the order_lines rows
        // without ever reading the orders back out.
        $firstOrderId = ((int) DB::table('orders')->max('id')) + 1;

        /** @var array<int, int> $prices widget id => price_cents */
        $prices = DB::table('widgets')
            ->orderBy('id')
            ->pluck('price_cents', 'id')
            ->map(fn ($price): int => (int) $price)
            ->all();

        // Widget ids come from the actual rows (no contiguity assumption —
        // the catalog may have been edited between seed runs).
        $widgetIds = array_keys($prices);
        $widgetCount = count($widgetIds);

        $statuses = ['placed', 'placed', 'placed', 'fulfilled', 'draft'];

        $orders = [];
        $lines = [];
        $lineCount = 0;

        for ($i = 0; $i < self::ORDER_COUNT; $i++) {
            $orderId = $firstOrderId + $i;

            // Spread creation over ~347 days (10 minutes apart, oldest
            // first) so created_at sorts and the status filter both have
            // something real to chew on.
            $createdAt = $now->copy()->subMinutes((self::ORDER_COUNT - $i) * 10)->toDateTimeString();

            $orders[] = [
                'status' => $statuses[$i % count($statuses)],
                'customer_email' => sprintf('customer%05d@example.com', $i % 10_000),
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ];

            // 5..15 lines, deterministic per order — reruns produce the
            // same shape, so measured query timings are comparable.
            $linesForOrder = 5 + ($i % 11);

            for ($j = 0; $j < $linesForOrder; $j++) {
                $widgetId = $widgetIds[($i + $j * 17) % $widgetCount];

                $lines[] = [
                    'order_id' => $orderId,
                    'widget_id' => $widgetId,
                    'quantity' => 1 + (($i + $j) % 9),
                    'unit_price_cents' => $prices[$widgetId],
                    'created_at' => $createdAt,
                    'updated_at' => $createdAt,
                ];
                $lineCount++;
            }

            // Flush in fixed chunks: one multi-row INSERT per 1,000 rows
            // keeps statements comfortably under packet/parameter limits
            // and keeps PHP memory flat instead of holding 500k arrays.
            if (count($orders) >= self::CHUNK_SIZE) {
                DB::table('orders')->insert($orders);
                $orders = [];
            }

            while (count($lines) >= self::CHUNK_SIZE) {
                DB::table('order_lines')->insert(array_splice($lines, 0, self::CHUNK_SIZE));
            }

            if (($i + 1) % 5_000 === 0) {
                $this->command->info(sprintf(
                    'Orders: %s / %s (lines so far: %s)',
                    number_format($i + 1),
                    number_format(self::ORDER_COUNT),
                    number_format($lineCount),
                ));
            }
        }

        // Whatever is left after the last full chunk.
        if ($orders !== []) {
            DB::table('orders')->insert($orders);
        }

        if ($lines !== []) {
            DB::table('order_lines')->insert($lines);
        }

        $this->command->info(sprintf(
            'Orders: %s inserted, order lines: %s inserted.',
            number_format(self::ORDER_COUNT),
            number_format($lineCount),
        ));
    }
}
