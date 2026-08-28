<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Enough data for the app to look like a system rather than a fixture:
 * ~200 widgets, ~2,000 orders, ~20,000 order lines. The orders table then has
 * real depth to page through, and the footer has a total worth showing.
 *
 * It was originally sized at 50,000 orders for an N+1 and deep-OFFSET
 * exercise. That exercise is gone, and half a million rows is a lot to carry,
 * and to wait for on every fresh clone, for a table nobody pages to the end
 * of.
 *
 * `make up` runs this as part of provisioning, so a fresh clone has the
 * dataset without a second command. That makes re-run behaviour
 * load-bearing: the orders insert appends from max(id), so an unguarded rerun
 * would add another 2,000 orders on every boot. Two behaviours, split by
 * intent:
 *
 *     php artisan db:seed --class=BigOrderSeeder     # skips if already seeded
 *     BIG_SEED_FRESH=1 php artisan db:seed …         # truncates first
 *                                                    # (config/seeding.php)
 *
 * Provisioning takes the first. `make seed-big` takes the second, because
 * there a developer asked for the dataset by name and a clean slate is what
 * they mean. Booting the stack is never allowed to destroy data.
 *
 * Everything here is raw DB::table()->insert() in 1,000-row chunks. At
 * this volume Eloquent is the wrong tool: half a million Model::create()
 * calls means half a million INSERT statements plus model hydration and
 * event dispatch per row: minutes of overhead to generate data no event
 * listener should react to anyway. Bulk inserts do it in seconds, and the
 * silence of model events here is a feature: seeding is not "placing
 * orders", so no confirmation emails belong on the queue.
 */
class BigOrderSeeder extends Seeder
{
    private const int WIDGET_COUNT = 200;

    private const int ORDER_COUNT = 2_000;

    /** Lines per order cycle through 5..15 (average 10) => ~20k lines. */
    private const int CHUNK_SIZE = 1_000;

    public function run(): void
    {
        // sqlite (the test driver) would technically survive this, but the
        // exercise is about Postgres query plans. OFFSET costs and index
        // seeks. Seeding half a million rows into :memory: teaches nothing
        // and stalls the suite, so decline politely instead.
        if (DB::connection()->getDriverName() === 'sqlite') {
            $this->command->warn(
                'BigOrderSeeder skipped: the sqlite driver is for tests. '
                .'Run it against Postgres (the db container) for the populated app.',
            );

            return;
        }

        if (config('seeding.big_fresh') === true) {
            // Only the two demo tables, and only when asked. Widgets survive:
            // seedWidgets() upserts on sku, so it is already re-runnable, and
            // order_lines points at it.
            $this->command->info('BIG_SEED_FRESH is set: truncating orders and order_lines first.');
            DB::statement('TRUNCATE order_lines, orders RESTART IDENTITY CASCADE');
        } elseif (DB::table('orders')->count() >= self::ORDER_COUNT) {
            $this->command->info(sprintf(
                'BigOrderSeeder skipped: %s orders already present. Run `make seed-big` to rebuild the dataset from scratch.',
                number_format(DB::table('orders')->count()),
            ));

            return;
        }

        // One transaction: either the full catalog and all its rows land, or
        // nothing does. A crashed run must not strand partial state that
        // makes the next run die on a unique constraint.
        DB::transaction(function (): void {
            $this->seedWidgets();
            $this->seedOrdersAndLines();
        });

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

        // upsert keyed on sku: re-runs (and partial past runs) are welcome.
        DB::table('widgets')->upsert($widgets, ['sku'], ['name', 'price_cents', 'stock', 'updated_at']);

        $this->command->info(sprintf('Widgets: %d upserted.', self::WIDGET_COUNT));
    }

    private function seedOrdersAndLines(): void
    {
        $now = now();

        // Order rows carry explicit ids so the order_lines rows can be built
        // without reading orders back out, and without assuming the pgsql
        // sequence agrees with max(id). The sequence is realigned at the end.
        $firstOrderId = ((int) DB::table('orders')->max('id')) + 1;

        /** @var array<int, int> $prices widget id => price_cents */
        $prices = DB::table('widgets')
            ->orderBy('id')
            ->pluck('price_cents', 'id')
            ->map(fn ($price): int => (int) $price)
            ->all();

        // Widget ids come from the actual rows (no contiguity assumption,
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
                'id' => $orderId,
                'status' => $statuses[$i % count($statuses)],
                'customer_email' => sprintf('customer%05d@example.com', $i % 10_000),
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ];

            // 5..15 lines, deterministic per order: reruns produce the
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
            // and keeps PHP memory flat instead of holding every row at once.
            //
            // ORDER MATTERS: lines fill ~10x faster than orders, so the
            // pending parent orders must flush BEFORE any line chunk goes
            // out, or the FK on order_lines.order_id rejects the batch.
            if (count($lines) >= self::CHUNK_SIZE || count($orders) >= self::CHUNK_SIZE) {
                // $orders is never empty here: this iteration pushed one above.
                DB::table('orders')->insert($orders);
                $orders = [];

                while (count($lines) >= self::CHUNK_SIZE) {
                    DB::table('order_lines')->insert(array_splice($lines, 0, self::CHUNK_SIZE));
                }
            }

            if (($i + 1) % 500 === 0) {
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

        // Explicit-id inserts leave the pgsql sequence behind; realign it or
        // the next POST /api/orders dies on a duplicate primary key.
        DB::statement(
            "SELECT setval(pg_get_serial_sequence('orders', 'id'), (SELECT max(id) FROM orders))",
        );

        $this->command->info(sprintf(
            'Orders: %s inserted, order lines: %s inserted.',
            number_format(self::ORDER_COUNT),
            number_format($lineCount),
        ));
    }
}
