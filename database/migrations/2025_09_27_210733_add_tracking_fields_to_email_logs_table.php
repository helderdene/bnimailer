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
        Schema::table('email_logs', function (Blueprint $table) {
            $table->timestamp('delivered_at')->nullable()->after('sent_at');
            $table->timestamp('opened_at')->nullable()->after('delivered_at');
            $table->timestamp('clicked_at')->nullable()->after('opened_at');
            $table->integer('open_count')->default(0)->after('clicked_at');
            $table->integer('click_count')->default(0)->after('open_count');

            // Add indexes for performance
            $table->index('opened_at');
            $table->index('clicked_at');
            $table->index(['event_id', 'email_type']);
            $table->index(['client_id', 'sent_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('email_logs', function (Blueprint $table) {
            $table->dropColumn([
                'delivered_at',
                'opened_at',
                'clicked_at',
                'open_count',
                'click_count'
            ]);

            $table->dropIndex(['opened_at']);
            $table->dropIndex(['clicked_at']);
            $table->dropIndex(['event_id', 'email_type']);
            $table->dropIndex(['client_id', 'sent_at']);
        });
    }
};