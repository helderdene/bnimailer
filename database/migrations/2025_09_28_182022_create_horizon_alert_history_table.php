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
        Schema::create('horizon_alert_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('alert_rule_id')->constrained('horizon_alert_rules')->onDelete('cascade');
            $table->timestamp('triggered_at');
            $table->timestamp('resolved_at')->nullable();
            $table->json('alert_details')->nullable();
            $table->boolean('notification_sent')->default(false);
            $table->timestamp('notification_sent_at')->nullable();
            $table->timestamps();

            $table->index('triggered_at');
            $table->index('resolved_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('horizon_alert_history');
    }
};