<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * تذكيرات العناية بنباتات الحديقة
     */
    public function up(): void
    {
        Schema::create('care_reminders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_plant_id')->constrained('user_plants')->cascadeOnDelete();
            $table->enum('care_type', ['watering', 'fertilizing', 'other']);
            $table->unsignedSmallInteger('interval_days');
            $table->date('next_date');
            $table->enum('status', ['active', 'paused'])->default('active');
            $table->timestamps();

            $table->index(['status', 'next_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('care_reminders');
    }
};
