<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('route_prices', function (Blueprint $table) {
            $table->id();
            $table->string('from_city', 120);
            $table->string('to_city', 120);
            $table->decimal('min_price', 10, 2);
            $table->decimal('max_price', 10, 2);
            $table->unique(['from_city', 'to_city']);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('route_prices');
    }
};
