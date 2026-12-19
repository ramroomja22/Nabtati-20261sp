<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * سجل عمليات العناية المنفذة
     */
    public function up(): void
    {
        Schema::create('care_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_plant_id')->constrained('user_plants')->cascadeOnDelete();
            $table->foreignId('care_reminder_id')->nullable()->constrained('care_reminders')->nullOnDelete();
            $table->enum('care_type', ['watering', 'fertilizing', 'other']);
            $table->timestamp('performed_at')->useCurrent();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('care_logs');
    }
};
