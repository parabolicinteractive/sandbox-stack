<?php

use App\Application\Jobs\SendOrderConfirmation;
use App\Domain\Orders\Models\Order;
use App\Domain\Orders\Models\Widget;
use Illuminate\Support\Facades\Queue;

// The HTTP seam, tested from the outside: real routes, real middleware,
// real JSON. These tests know nothing about QueryBuilder or the action —
// they pin the CONTRACT the SPA (and any future floor-scanner client)
// depends on.

describe('GET /api/orders (offset pagination)', function (): void {
    it('lists orders as a paginated resource collection', function (): void {
        Order::factory()->count(3)->create();

        $this->getJson('/api/orders')
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonStructure([
                'data' => [['id', 'status', 'customer_email', 'created_at']],
                // Offset pagination's selling point: page links and a total.
                'links' => ['first', 'last', 'prev', 'next'],
                'meta' => ['current_page', 'last_page', 'total'],
            ]);
    });

    it('filters by status', function (): void {
        Order::factory()->count(2)->create();          // placed
        Order::factory()->draft()->count(3)->create();

        $this->getJson('/api/orders?filter[status]=draft')
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('data.0.status', 'draft');
    });

    it('sorts by created_at descending', function (): void {
        $old = Order::factory()->create(['created_at' => now()->subDays(2)]);
        $new = Order::factory()->create(['created_at' => now()]);

        $this->getJson('/api/orders?sort=-created_at')
            ->assertOk()
            ->assertJsonPath('data.0.id', $new->id)
            ->assertJsonPath('data.1.id', $old->id);
    });

    it('includes lines and their widgets on request', function (): void {
        $widget = Widget::factory()->create(['name' => 'Chrome Flange']);
        $order = Order::factory()->create();
        $order->lines()->create([
            'widget_id' => $widget->id,
            'quantity' => 2,
            'unit_price_cents' => 750,
        ]);

        $this->getJson('/api/orders?include=lines.widget')
            ->assertOk()
            ->assertJsonPath('data.0.lines.0.quantity', 2)
            ->assertJsonPath('data.0.lines.0.widget.name', 'Chrome Flange');
    });

    it('omits lines unless requested', function (): void {
        Order::factory()->create();

        $this->getJson('/api/orders')
            ->assertOk()
            ->assertJsonMissingPath('data.0.lines');
    });
});

describe('GET /api/orders/cursor (cursor pagination)', function (): void {
    it('pages with a cursor instead of page numbers', function (): void {
        Order::factory()->count(20)->create();

        $first = $this->getJson('/api/orders/cursor')
            ->assertOk()
            ->assertJsonCount(15, 'data')
            // The price of constant-time depth: no page numbers, no total.
            ->assertJsonMissingPath('meta.total')
            ->assertJsonMissingPath('meta.last_page');

        $cursor = $first->json('meta.next_cursor');
        expect($cursor)->toBeString();

        // The cursor walks the remaining rows without overlap.
        $this->getJson('/api/orders/cursor?cursor='.$cursor)
            ->assertOk()
            ->assertJsonCount(5, 'data');
    });
});

describe('POST /api/orders', function (): void {
    it('places an order and returns 201 with the created resource', function (): void {
        Queue::fake();

        $widget = Widget::factory()->create(['price_cents' => 500, 'stock' => 10]);

        $this->postJson('/api/orders', [
            'customer_email' => 'buyer@example.com',
            'lines' => [
                ['widget_id' => $widget->id, 'quantity' => 4],
            ],
        ])
            ->assertCreated()
            ->assertJsonPath('data.status', 'placed')
            ->assertJsonPath('data.customer_email', 'buyer@example.com')
            ->assertJsonPath('data.lines.0.unit_price_cents', 500);

        expect($widget->refresh()->stock)->toBe(6);

        // The full slice, end to end: HTTP -> action -> event -> listener
        // -> queued job. The request already returned; the email did not
        // happen yet. That is the async seam working.
        Queue::assertPushed(SendOrderConfirmation::class);
    });

    it('returns 422 with shortage details when stock is insufficient', function (): void {
        $widget = Widget::factory()->create(['name' => 'Rare Gizmo', 'stock' => 2]);

        $this->postJson('/api/orders', [
            'customer_email' => 'buyer@example.com',
            'lines' => [
                ['widget_id' => $widget->id, 'quantity' => 3],
            ],
        ])
            ->assertUnprocessable()
            ->assertJsonPath('shortages.0.name', 'Rare Gizmo')
            ->assertJsonPath('shortages.0.requested', 3)
            ->assertJsonPath('shortages.0.available', 2);

        // Refused means refused: nothing was created, nothing decremented.
        expect(Order::count())->toBe(0)
            ->and($widget->refresh()->stock)->toBe(2);
    });

    it('rejects malformed input before the domain ever sees it', function (): void {
        $this->postJson('/api/orders', [
            'customer_email' => 'not-an-email',
            'lines' => [],
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['customer_email', 'lines']);

        // A widget id that does not exist is a VALIDATION failure (422 via
        // exists:widgets), not a 500 from deep inside the action.
        $this->postJson('/api/orders', [
            'customer_email' => 'buyer@example.com',
            'lines' => [['widget_id' => 999_999, 'quantity' => 1]],
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['lines.0.widget_id']);
    });
});

it('honors per_page and clamps it to a sane ceiling', function (): void {
    Order::factory()->count(5)->create();

    $this->getJson('/api/orders?per_page=2')
        ->assertOk()
        ->assertJsonCount(2, 'data');

    // A hostile per_page cannot turn one request into a table scan.
    $this->getJson('/api/orders?per_page=999999')
        ->assertOk()
        ->assertJsonPath('meta.per_page', 100);

    $this->getJson('/api/orders/cursor?per_page=2')
        ->assertOk()
        ->assertJsonCount(2, 'data');
});
