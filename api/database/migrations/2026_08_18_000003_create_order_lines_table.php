<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_lines', function (Blueprint $table): void {
            $table->id();
            // Lines die with their order; widgets outlive the orders that
            // reference them, so deleting a still-referenced widget is an
            // error we want the database to raise, not silently cascade.
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('widget_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('quantity');
            // Price is COPIED from the widget at placement time, not joined
            // at read time. Orders are historical facts: repricing a widget
            // must never rewrite what a customer already agreed to pay.
            $table->unsignedInteger('unit_price_cents');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_lines');
    }
};
