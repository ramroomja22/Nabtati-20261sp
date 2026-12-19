<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * المشاتل: كل مشتل له مسؤول واحد فقط (manager_id فريد)
     */
    public function up(): void
    {
        Schema::create('nurseries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('manager_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('name');
            $table->text('address');
            $table->decimal('latitude', 9, 6);
            $table->decimal('longitude', 9, 6);
            $table->string('phone', 30);
            $table->enum('store_status', ['open', 'busy', 'closed'])->default('open');
            $table->boolean('delivery_service_available')->default(false);
            $table->decimal('delivery_base_fee', 10, 2)->default(0);
            $table->decimal('delivery_fee_per_km', 10, 2)->default(0);
            $table->boolean('arrangement_service_available')->default(false);
            $table->decimal('arrangement_fee', 10, 2)->default(0);
            $table->string('wallet_name');
            $table->string('wallet_account');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nurseries');
    }
};
