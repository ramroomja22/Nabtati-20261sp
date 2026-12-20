<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * تقييم حالة النبات من الصورة
     */
    public function up(): void
    {
        Schema::create('plant_inspections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('user_plant_id')->nullable()->constrained('user_plants')->nullOnDelete();
            $table->string('image_path');
            $table->text('result')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plant_inspections');
    }
};
