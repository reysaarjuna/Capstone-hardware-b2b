<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();

            $table->string('order_number', 50)->unique();

            $table->string('status', 30)
                ->default('pending');

            $table->decimal('subtotal', 15, 2);

            $table->decimal('shipping_cost', 15, 2)
                ->default(0);

            $table->decimal('total', 15, 2);

            $table->string('shipping_name', 150);
            $table->string('shipping_phone', 30);
            $table->text('shipping_address');

            $table->decimal('subtotal', 15, 2);
            $table->decimal('shipping_cost', 15, 2)->default(0);
            $table->decimal('total', 15, 2);

            $table->text('notes')->nullable();

            $table->timestamps();

            $table->index('user_id');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
