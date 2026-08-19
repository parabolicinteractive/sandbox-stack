<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table): void {
            $table->id();
            // Stored as a plain string rather than a database-native enum:
            // adding a status to a Postgres enum type needs ALTER TYPE and
            // a lock; adding one to a PHP backed enum is a one-line diff.
            // The PHP cast (OrderStatus) is what actually guards the values.
            $table->string('status')->default('draft');
            $table->string('customer_email');
            $table->timestamps();

            // Both hot query paths get an index: the API filters by status
            // and sorts by created_at. Without these, the 500k-row seeder
            // from Exercise 04 turns every list request into a full scan.
            $table->index('status');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
