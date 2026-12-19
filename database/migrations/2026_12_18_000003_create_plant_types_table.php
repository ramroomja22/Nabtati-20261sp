<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * موسوعة أنواع النباتات (يديرها مدير النظام)
     */
    public function up(): void
    {
        Schema::create('plant_types', function (Blueprint $table) {
            $table->id();
            $table->string('common_name');
            $table->string('scientific_name')->nullable();
            $table->text('description');
            $table->text('watering_info');
            $table->text('light_info');
            $table->text('temperature_info');
            $table->text('humidity_info');
            $table->text('fertilizing_info');
            $table->text('suitable_soil_info');
            $table->enum('light_level', ['low', 'medium', 'bright']);
            $table->enum('space_size', ['small', 'medium', 'large']);
            $table->enum('care_level', ['easy', 'medium', 'hard']);
            $table->timestamps();

            $table->index('common_name');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plant_types');
    }
};
