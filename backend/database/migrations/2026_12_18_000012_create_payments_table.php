<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * إثباتات الدفع: لطلب عادي أو لطلب خاص (واحد منهما فقط)
     */
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->nullable()->constrained('orders')->cascadeOnDelete();
            $table->foreignId('special_request_id')->nullable()->constrained('special_requests')->cascadeOnDelete();
            $table->decimal('amount', 10, 2);
            $table->string('proof_path');
            $table->enum('status', ['pending_review', 'confirmed', 'resubmit_required'])->default('pending_review');
            $table->timestamp('submitted_at')->useCurrent();
            $table->timestamp('reviewed_at')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
