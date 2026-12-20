<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * الطلبات: كل طلب تابع لعميل واحد ومشتل واحد
     */
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('nursery_id')->constrained('nurseries')->restrictOnDelete();
            $table->enum('status', [
                'pending_confirmation', 'confirmed', 'preparing', 'out_for_delivery',
                'ready_for_pickup', 'completed', 'cancelled', 'rejected',
            ])->default('pending_confirmation');
            $table->enum('receive_type', ['delivery', 'pickup']);
            $table->text('delivery_address')->nullable();
            $table->decimal('delivery_latitude', 9, 6)->nullable();
            $table->decimal('delivery_longitude', 9, 6)->nullable();
            $table->decimal('delivery_fee', 10, 2)->default(0);
            $table->decimal('arrangement_fee', 10, 2)->default(0);
            $table->decimal('products_total', 10, 2);
            $table->decimal('total_price', 10, 2);
            $table->timestamps();

            $table->index(['nursery_id', 'status']);
            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
