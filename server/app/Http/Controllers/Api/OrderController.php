<?php

namespace App\Http\Controllers\Api;

use App\Domain\Orders\Actions\PlaceOrder;
use App\Domain\Orders\Models\Order;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreOrderRequest;
use App\Http\Resources\OrderResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

/**
 * Thin by design: translate HTTP to the domain and back, decide nothing.
 * Reads go through spatie/laravel-query-builder (the client asks, the
 * allow-list answers); the write goes through the PlaceOrder action.
 */
class OrderController extends Controller
{
    /**
     * GET /api/orders. OFFSET pagination.
     *
     * paginate() runs `LIMIT 15 OFFSET (page-1)*15` plus a COUNT(*). The
     * COUNT is what buys the page numbers and total in the response meta,
     * and the OFFSET is what rots at depth: Postgres cannot seek to row
     * 7,485; it scans and discards the 7,484 rows before it. Real-world
     * numbers on multi-million-row tables run ~5ms at page 1 to ~800ms by
     * page 500. Page numbers are worth that price on admin screens where
     * humans rarely pass page 10: they are the wrong tool under infinite
     * scroll or an export loop. See /orders/cursor for the alternative.
     */
    public function index(): AnonymousResourceCollection
    {
        $orders = QueryBuilder::for(
            // One SUM in the page query rather than a query per row: the total
            // the table footer needs, at the cost exercise 04 argues for. It
            // goes on the query handed to QueryBuilder rather than into the
            // chain below, because withSum returns an Eloquent builder and
            // ends the Spatie one.
            Order::query()->withSum('lines as total_cents', DB::raw('quantity * unit_price_cents'))
        )
            // Allow-lists, not pass-through: a client asking for an
            // unlisted filter/sort/include gets a 400, so the API surface
            // (and its index needs) stays deliberate.
            ->allowedFilters(AllowedFilter::exact('status'))
            ->allowedSorts('created_at')
            ->allowedIncludes('lines.widget')
            ->defaultSort('-created_at')
            ->paginate($this->perPage())
            // Keep filter/sort/include params on the generated page links,
            // or page 2 silently drops the client's filters.
            ->appends(request()->query());

        return OrderResource::collection($orders);
    }

    /**
     * GET /api/orders/cursor. CURSOR pagination.
     *
     * cursorPaginate() encodes the last row's sort values into an opaque
     * cursor and pages with `WHERE id > ?`: an index seek, so page 500
     * costs what page 1 costs, at any table size, forever. No COUNT(*)
     * runs at all. The price is baked into the response shape: meta has
     * next_cursor/prev_cursor but no total and no last_page, so a UI
     * cannot render "Page 3 of 42" from this endpoint. Choosing between
     * these endpoints is choosing what the UI is allowed to promise.
     *
     * The sort is pinned to `id` because a cursor needs a UNIQUE ordering:
     * paging on a non-unique column (created_at ties) can skip or repeat
     * rows at the boundaries. Auto-increment ids also arrive in creation
     * order, so newest-first here is `-id`, free of tie-break trouble.
     */
    public function cursor(): AnonymousResourceCollection
    {
        $orders = QueryBuilder::for(
            // One SUM in the page query rather than a query per row: the total
            // the table footer needs, at the cost exercise 04 argues for. It
            // goes on the query handed to QueryBuilder rather than into the
            // chain below, because withSum returns an Eloquent builder and
            // ends the Spatie one.
            Order::query()->withSum('lines as total_cents', DB::raw('quantity * unit_price_cents'))
        )
            ->allowedFilters(AllowedFilter::exact('status'))
            ->allowedIncludes('lines.widget')
            ->defaultSort('id')
            ->cursorPaginate($this->perPage())
            ->appends(request()->query());

        return OrderResource::collection($orders);
    }

    /**
     * POST /api/orders.
     *
     * The whole write path in one line each: validated shape (FormRequest)
     * -> typed DTO -> domain decision (action) -> contract (resource).
     * InsufficientStock is deliberately NOT caught here: bootstrap/app.php
     * maps it to a 422 for every current and future endpoint at once.
     */
    public function store(StoreOrderRequest $request, PlaceOrder $placeOrder): JsonResponse
    {
        $order = $placeOrder->handle($request->toDomainData());

        return OrderResource::make($order->load('lines.widget'))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * The SPA sends per_page on both list endpoints. Clamped so a client
     * cannot ask Postgres for a 100k-row page: floor 1, ceiling 100,
     * default 15 (Laravel's own).
     */
    private function perPage(): int
    {
        return min(100, max(1, (int) request()->input('per_page', 15)));
    }
}
