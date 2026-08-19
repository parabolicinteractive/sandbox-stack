<?php

namespace Database\Seeders;

use App\Domain\Orders\Models\Widget;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     *
     * Idempotent on purpose — a starter's seeder gets run repeatedly.
     */
    public function run(): void
    {
        // A shelf of widgets so POST /api/orders has something to sell.
        if (Widget::count() === 0) {
            Widget::factory()->count(20)->create(['stock' => 100]);
        }

        User::firstOrCreate(
            ['email' => 'test@example.com'],
            ['name' => 'Test User', 'password' => bcrypt('password')],
        );
    }
}
