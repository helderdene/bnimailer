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
        Schema::table('events', function (Blueprint $table) {
            $table->boolean('email_campaign_enabled')->default(true)->after('status');
            $table->timestamp('attendance_recorded_at')->nullable()->after('attendance_updated_at');
            $table->index('attendance_recorded_at', 'idx_attendance_recorded');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->dropIndex('idx_attendance_recorded');
            $table->dropColumn('email_campaign_enabled');
            $table->dropColumn('attendance_recorded_at');
        });
    }
};
