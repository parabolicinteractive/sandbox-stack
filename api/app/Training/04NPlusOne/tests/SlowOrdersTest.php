<?php

declare(strict_types=1);

namespace App\Training\NPlusOne04\Tests;

use App\Domain\Orders\Models\Order;
use App\Domain\Orders\Models\OrderLine;
use App\Domain\Orders\Models\Widget;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Query-COUNT tests, not output tests. The endpoint's JSON is perfectly
 * correct today, so asserting on the body would tell you nothing — the
 * defect only exists in how many round trips the database took to build
 * it. expectsDatabaseQueryCount() starts counting at the moment it is
 * called (seeding above it is free) and asserts when the test ends.
 *
 * Class-style rather than Pest it() functions because numbered Training
 * directories are not valid PHP namespaces — see Exercise 02's test file.
 * The controller itself needs no require here: routes/api.php pulls in
 * routes/training.php on every boot, which loads it.
 */
final class SlowOrdersTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A catalogue small enough to read: four widgets, $orders orders,
     * three lines each. Line count is what multiplies the damage.
     */
    private function seedOrders(int $orders): void
    {
        $widgets = Widget::factory()->count(4)->create();

        Order::factory()
            ->count($orders)
            ->create()
            ->each(function (Order $order) use ($widgets): void {
                foreach ($widgets->random(3) as $widget) {
                    OrderLine::factory()->create([
                        'order_id' => $order->id,
                        'widget_id' => $widget->id,
                    ]);
                }
            });
    }

    /**
     * RED TODAY — and the failure message is the whole exercise.
     *
     * A page of orders should cost a FIXED number of queries:
     *   1 SELECT COUNT(*)         (paginate's total)
     *   1 SELECT ... LIMIT 10     (the page of orders)
     *   1 SELECT ... IN (...)     (all their lines, batched)
     *   1 SELECT ... IN (...)     (all referenced widgets, batched)
     *
     * Today the lazy loads in SlowOrdersController issue one query per
     * order plus one per line instead, so with 5 orders x 3 lines the
     * failure reads 22 queries, not 4: 2 + 5 (lines) + 15 (widgets).
     * That 22 is the N+1 count — watch it climb if you raise the seed
     * numbers, which is precisely what production traffic will do.
     */
    #[Test]
    public function a_page_of_orders_costs_a_fixed_number_of_queries(): void
    {
        $this->seedOrders(5);

        $this->expectsDatabaseQueryCount(4);

        $this->getJson('/api/training/slow-orders')->assertOk();
    }

    /**
     * THE SPEC FOR THE FIXED VERSION — the class-style spelling of Pest's
     * ->todo(): parked as incomplete until the fix lands. Twice the
     * orders, same four queries; eager loading batches per PAGE, not per
     * row, so the count must not move. Exercise step 4 deletes the
     * markTestIncomplete() line, and this test holds the line forever.
     *
     * (Fun footnote: point PHPStan at this file and it reports the body
     * below as unreachable — markTestIncomplete() always throws, so until
     * you delete that line the analyser is right. The gates exclude
     * Training precisely so deliberate imperfections like this can exist.)
     */
    #[Test]
    public function the_query_count_does_not_grow_with_the_page_contents(): void
    {
        // @FIXME (step 4, the last one): once SlowOrdersController eager-loads
        // with('lines.widget'), delete the single line below — nothing else.
        $this->markTestIncomplete('TODO Exercise 04: delete this line after adding ->with(\'lines.widget\') in SlowOrdersController.');

        $this->seedOrders(10);

        $this->expectsDatabaseQueryCount(4);

        $this->getJson('/api/training/slow-orders')->assertOk();
    }
}
