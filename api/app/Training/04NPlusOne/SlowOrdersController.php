<?php

declare(strict_types=1);

namespace App\Training\NPlusOne04;

use App\Domain\Orders\Models\Order;
use App\Domain\Orders\Models\OrderLine;
use Illuminate\Http\JsonResponse;

/**
 * EXERCISE 04 — correct is not fast.
 *
 * This endpoint returns exactly the right JSON. Every test of its OUTPUT
 * passes. It is also hiding a query-per-row explosion that no amount of
 * staring at the response will reveal — you have to count queries, with
 * Debugbar's query panel in the browser or expectsDatabaseQueryCount()
 * in a test (tests/SlowOrdersTest.php does the counting here).
 *
 * Deliberately NOT in app/Http with the real controllers: the real
 * OrderController demonstrates the correct pattern, and the main gates
 * exclude app/Training so this one can stay wrong in peace.
 *
 * See README.md in this directory for the walkthrough.
 */
final class SlowOrdersController
{
    public function __invoke(): JsonResponse
    {
        // Ten orders per page, newest first, plain OFFSET pagination.
        // paginate() reads ?page= from the request for us. Two queries so
        // far: SELECT COUNT(*) for the page links, then the page itself
        // with LIMIT 10 OFFSET (page-1)*10 — and that OFFSET is its own
        // lesson: Postgres produces then THROWS AWAY every earlier row,
        // so ?page=1 is milliseconds while ?page=50000 against the
        // BigOrderSeeder data is not. Run `pnpm run seed:big` and try both.
        // @FIXME: eager-load the whole path in the one query below —
        //   Order::query()->with('lines.widget')...
        // 40+ queries collapse to 3. Then un-todo the second test in
        // tests/ and rerun `pnpm run exercise -- N=04`: both tests green.
        $orders = Order::query()->with('lines.widget')->latest('id')->paginate(10);

        $data = $orders->getCollection()->map(fn (Order $order): array => [
            'id' => $order->id,
            'status' => $order->status,
            'customer_email' => $order->customer_email,

            // THE N+1, PART ONE: $order->lines on a model whose lines were
            // never loaded triggers a lazy SELECT ... WHERE order_id = ?
            // — one extra query PER ORDER on the page.
            'lines' => $order->lines->map(fn (OrderLine $line): array => [

                // PART TWO, the multiplier: $line->widget lazy-loads AGAIN,
                // one query PER LINE. Ten orders x three lines each and
                // this innocent-looking property read has issued 30 SELECTs
                // for widgets alone. The database is fine; the 40+ round
                // trips are what kill the response time.
                'widget' => $line->widget->name,
                'quantity' => $line->quantity,
                'unit_price_cents' => $line->unit_price_cents,
            ])->all(),
        ])->all();

        // THE FIX (exercise step 3) is one line back at the query:
        //   Order::query()->with('lines.widget')->latest('id')->paginate(10)
        // which collapses per-row lazy loads into exactly two batched
        // queries (WHERE order_id IN (...), WHERE id IN (...)) no matter
        // how many rows the page holds. 2 + N + N*M queries becomes 4, flat.
        return response()->json([
            'data' => $data,
            'meta' => [
                'current_page' => $orders->currentPage(),
                'last_page' => $orders->lastPage(),
                'total' => $orders->total(),
            ],
        ]);
    }
}
