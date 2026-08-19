<?php

use Database\Seeders\BigOrderSeeder;
use Illuminate\Support\Facades\DB;

// The seeder's real workload (500k rows) only runs against Postgres in the
// containers — Exercise 04 territory. What the suite CAN pin down is the
// guard: on sqlite it must decline politely instead of grinding for
// minutes inside someone's test run or, worse, half-seeding :memory:.

it('declines to run on sqlite and seeds nothing', function (): void {
    $this->seed(BigOrderSeeder::class);

    expect(DB::table('widgets')->count())->toBe(0)
        ->and(DB::table('orders')->count())->toBe(0)
        ->and(DB::table('order_lines')->count())->toBe(0);
});
