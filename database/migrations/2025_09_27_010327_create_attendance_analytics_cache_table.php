<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('attendance_analytics_cache', function (Blueprint $table) {
            $table->id();
            $table->string('cache_key')->unique();
            $table->string('metric_type'); // 'overall', 'monthly', 'participant', 'event'
            $table->date('start_date');
            $table->date('end_date');
            $table->json('data');
            $table->timestamp('expires_at');
            $table->timestamps();

            // Indexes for efficient querying
            $table->index(['metric_type', 'start_date', 'end_date']);
            $table->index('expires_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('attendance_analytics_cache');
    }
};