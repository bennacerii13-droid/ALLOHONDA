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
        Schema::create('delivery_requests', function (Blueprint $table) {
            $table->id();
            $table->string('tracking_code', 32)->unique();
            $table->string('status', 32)->default('received')->index();
            $table->string('pickup_city', 120);
            $table->string('pickup_address');
            $table->string('dropoff_city', 120);
            $table->string('dropoff_address');
            $table->string('item_type', 80);
            $table->unsignedSmallInteger('quantity')->default(1);
            $table->string('size_description')->nullable();
            $table->decimal('weight_kg', 8, 2)->nullable();
            $table->string('photo_path')->nullable();
            $table->boolean('stairs')->default(false);
            $table->boolean('loading_help')->default(false);
            $table->unsignedSmallInteger('waiting_minutes')->default(0);
            $table->date('scheduled_date');
            $table->string('time_slot', 40);
            $table->string('recipient_name');
            $table->string('recipient_phone', 40);
            $table->boolean('cash_on_delivery')->default(false);
            $table->decimal('cod_amount', 10, 2)->nullable();
            $table->text('notes')->nullable();
            $table->decimal('min_price', 10, 2)->nullable();
            $table->decimal('max_price', 10, 2)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('delivery_requests');
    }
};
