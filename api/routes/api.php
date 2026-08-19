<?php

use App\Http\Controllers\Api\OrderController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Prefixed with /api via bootstrap/app.php. The SPA consumes these; so can
| any future client (floor scanners were the design driver for keeping the
| API separate from the frontend).
|
| Two list endpoints exist ON PURPOSE — same query, different pagination
| strategy. The tradeoff is a UX commitment, not a knob, so both are shown:
|
| GET /api/orders — OFFSET pagination (?page=N). Postgres executes OFFSET
| by scanning and DISCARDING every row before the requested page: ~5ms for
| page 1 vs ~800ms by page 500 on multi-million-row tables (seed with
| BigOrderSeeder and measure it yourself — that is Exercise 04). Worth
| paying when the UI genuinely needs numbered pages and a total count:
| admin tables, "Page 3 of 42", jump-to-page.
|
| GET /api/orders/cursor — CURSOR pagination (?cursor=...). Emits
| `WHERE id > ?` against the primary-key index, so page 500 costs the same
| as page 1: the database seeks straight to the boundary instead of
| counting its way there. The price: no page numbers, no total, no jumping
| ahead — only next/previous. The right default for infinite scroll and
| anything a scanner gun pages through.
|
*/

Route::get('/orders', [OrderController::class, 'index']);
Route::get('/orders/cursor', [OrderController::class, 'cursor']);
Route::post('/orders', [OrderController::class, 'store']);

// Training exercises (app/Training) register their routes here when
// present. The file is deleted wholesale with the exercises before real
// work begins, and this include disappears silently with it.
if (file_exists(__DIR__.'/training.php')) {
    require __DIR__.'/training.php';
}
