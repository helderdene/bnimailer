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
        Schema::create('horizon_alert_rules', function (Blueprint $table) {
            $table->id();
            $table->string('rule_name', 100)->unique();
            $table->enum('rule_type', ['queue_size', 'failure_rate', 'processing_time', 'job_specific']);
            $table->string('queue_name')->nullable();
            $table->string('job_class')->nullable();
            $table->decimal('threshold_value', 10, 2);
            $table->enum('comparison_operator', ['>', '<', '>=', '<=', '='])->default('>');
            $table->integer('time_window_minutes')->default(5);
            $table->boolean('enabled')->default(true);
            $table->string('alert_email')->nullable();
            $table->timestamps();

            $table->index('enabled');
            $table->index('rule_type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('horizon_alert_rules');
    }
};