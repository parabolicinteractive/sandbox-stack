# Exercise 04: Correct is not fast: N+1 queries, and OFFSET at depth

> Part one needs nothing but this terminal. **Part two, at the bottom, is the
> only place in the six that wants a browser** (Debugbar, at
> <http://localhost:8081>). Skip it if you are working through these in one
> sitting and come back.

**Tools on trial:** Debugbar (watch the query count live) and Pest's expectsDatabaseQueryCount: plus offset-vs-cursor pagination as an API design decision.

## The lesson

`GET /api/trials/slow-orders` returns exactly the right JSON. Every
assertion about its *output* would pass. It is also issuing **one query per
order plus one per line**: 22 queries for a five-order page in the test,
42 for a full page of ten orders with three lines each, and growing with
whatever production does next. Exercises 01–03 were about being *right*;
this one is about the failure mode that survives being right: the code
that is correct, reviewed, merged… and slow. You cannot see it in the
response. You have to **count queries**.

Two counters exist here:

- **Debugbar's query panel** (dev containers only): open the endpoint in
  the browser with the SPA running and watch the query list scroll.
- **`expectsDatabaseQueryCount()`** in `tests/SlowOrdersTest.php`: the
  same count, pinned in CI forever. That is the one that stops the
  regression from coming back.

## Run it

```sh
pnpm run exercise -- N=04        # or: bin/exercise.sh 04
```

## What the failure looks like

```
FAIL  App\Trials\NPlusOne04\Tests\SlowOrdersTest
 ⨯ a page of orders costs a fixed number of queries
 … the query count does not grow with the page contents → TODO Exercise 04…

Expected 4 database queries on the [sqlite] connection. 22 occurred.
Tests:  2 failed
```

That 22 *is* the N+1 arithmetic: 2 (COUNT + page SELECT) + 5 (lines, one
per order) + 15 (widgets, one per line). Raise the seed numbers and watch
it climb: that is what production traffic does to this endpoint.

## Fix it, step by step

1. Open `SlowOrdersController.php` and find the two lazy loads the comments
   point at (`$order->lines`, `$line->widget`).
2. Eager-load the whole graph in ONE place: the query:

   ```php
   $orders = Order::query()->with('lines.widget')->latest('id')->paginate(10);
   ```

   Nothing else changes; the `map()` code below is already fine, it was
   only ever the *loading* that was wrong.
3. Rerun. Both tests go green at exactly 4 queries
   (COUNT, page, `lines WHERE order_id IN (...)`, `widgets WHERE id IN (...)`).
   The second one doubles the orders and expects the same four, which is the
   whole point: eager loading batches per PAGE, not per row.

## What green looks like

```
 ✓ a page of orders costs a fixed number of queries
 ✓ the query count does not grow with the page contents
Tests:  2 passed
```

## Part two: the OFFSET cliff (live demo)

Query *count* is only half the story: this endpoint also paginates with
`?page=` (OFFSET). With the stack running:

```sh
pnpm run seed:big     # BigOrderSeeder: ~500k order lines
```

then compare in Debugbar's query panel (or with `curl -w '%{time_total}'`):

```
GET /api/trials/slow-orders?page=1
GET /api/trials/slow-orders?page=40000
```

Postgres executes a deep OFFSET by producing and **throwing away** every
earlier row: page 1 in milliseconds, deep pages in the hundreds of
milliseconds and rising with depth. `cursorPaginate()` instead emits
`WHERE id < ?` against the primary-key index, making the last page cost
the same as the first: at the price of no page numbers and no total.
The real API ships both, on purpose, with the tradeoff documented:
`GET /api/orders` (offset) vs `GET /api/orders/cursor`: read the comment
block in `routes/api.php`. Choosing between them is a UX commitment, not a
performance knob.

---

**Next:** `pnpm run exercise -- N=05`, two calls every other gate waves through.

`pnpm run trials` shows all six and which are green.
