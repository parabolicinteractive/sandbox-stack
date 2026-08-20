<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('widgets', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            // SKU is the human-facing identifier; unique at the database
            // level because application-level uniqueness checks race.
            $table->string('sku')->unique();
            // Money as integer cents, never float. 0.1 + 0.2 !== 0.3 in
            // floating point; accountants notice.
            $table->unsignedInteger('price_cents');
            $table->unsignedInteger('stock');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('widgets');
    }
};
