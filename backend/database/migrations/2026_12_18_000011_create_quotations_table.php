<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * عروض الأسعار التي يرسلها المشتل للطلب الخاص
     */
    public function up(): void
    {
        Schema::create('quotations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('special_request_id')->constrained('special_requests')->cascadeOnDelete();
            $table->decimal('price', 10, 2);
            $table->unsignedSmallInteger('workers_count');
            $table->string('duration', 100);
            $table->text('details');
            $table->enum('status', ['sent', 'accepted', 'cancelled'])->default('sent');
            $table->timestamp('sent_at')->useCurrent();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quotations');
    }
};
