<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * الطلبات الخاصة (ترتيب مناسبات، تنسيق حدائق، مساعدة بالزراعة)
     */
    public function up(): void
    {
        Schema::create('special_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('nursery_id')->constrained('nurseries')->restrictOnDelete();
            $table->enum('request_type', ['event_arrangement', 'garden_landscaping', 'planting_assistance']);
            $table->text('details');
            $table->text('location_address')->nullable();
            $table->decimal('location_latitude', 9, 6)->nullable();
            $table->decimal('location_longitude', 9, 6)->nullable();
            $table->date('required_date');
            $table->enum('status', [
                'submitted', 'rejected', 'quotation_sent', 'quotation_accepted', 'scheduled', 'completed',
            ])->default('submitted');
            $table->decimal('total_price', 10, 2)->nullable();
            $table->text('rejection_reason')->nullable();
            $table->timestamp('scheduled_start_at')->nullable();
            $table->timestamp('scheduled_end_at')->nullable();
            $table->timestamps();

            $table->index(['nursery_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('special_requests');
    }
};
