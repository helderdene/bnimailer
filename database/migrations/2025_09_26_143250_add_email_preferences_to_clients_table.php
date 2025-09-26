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
        Schema::table('clients', function (Blueprint $table) {
            if (!Schema::hasColumn('clients', 'email_preferences')) {
                $table->json('email_preferences')->nullable()->after('notes')->comment('Stores email opt-in/out preferences');
            }
            if (!Schema::hasColumn('clients', 'last_email_sent_at')) {
                $table->timestamp('last_email_sent_at')->nullable()->after('email_preferences');
                $table->index('last_email_sent_at', 'idx_last_email_sent');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->dropIndex('idx_last_email_sent');
            $table->dropColumn('email_preferences');
            $table->dropColumn('last_email_sent_at');
        });
    }
};
