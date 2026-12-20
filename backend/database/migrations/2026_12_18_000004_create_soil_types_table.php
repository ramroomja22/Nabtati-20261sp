<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * موسوعة أنواع التربة (يديرها مدير النظام)
     */
    public function up(): void
    {
        Schema::create('soil_types', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('scientific_name')->nullable();
            $table->text('composition');
            $table->text('properties');
            $table->string('ph_range', 50);
            $table->text('drainage_info');
            $table->text('use_info');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('soil_types');
    }
};
