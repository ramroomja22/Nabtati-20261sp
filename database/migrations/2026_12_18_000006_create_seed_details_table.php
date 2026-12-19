<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * تفاصيل البذور: علاقة 1 إلى 1 مع المنتج (product_id هو المفتاح الأساسي)
     */
    public function up(): void
    {
        Schema::create('seed_details', function (Blueprint $table) {
            $table->foreignId('product_id')->primary()->constrained('products')->cascadeOnDelete();
            $table->foreignId('germination_soil_id')->nullable()->constrained('soil_types')->nullOnDelete();
            $table->text('sowing_instructions');
            $table->string('planting_season', 100);
            $table->unsignedSmallInteger('germination_days');
            $table->text('germination_care');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seed_details');
    }
};
