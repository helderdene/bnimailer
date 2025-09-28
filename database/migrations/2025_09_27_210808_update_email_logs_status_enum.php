<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // SQLite doesn't support modifying ENUMs directly, need to recreate the column
        if (config('database.default') === 'sqlite') {
            // First drop any indexes that include the status column
            try {
                Schema::table('email_logs', function (Blueprint $table) {
                    $table->dropIndex('idx_status_created');
                });
            } catch (\Exception $e) {
                // Index might not exist
            }

            Schema::table('email_logs', function (Blueprint $table) {
                $table->string('status_new', 20)->nullable();
            });

            // Copy existing values
            DB::statement('UPDATE email_logs SET status_new = status');

            Schema::table('email_logs', function (Blueprint $table) {
                $table->dropColumn('status');
            });

            Schema::table('email_logs', function (Blueprint $table) {
                $table->enum('status', ['pending', 'sent', 'delivered', 'failed', 'bounced', 'cancelled'])
                    ->default('pending')
                    ->after('subject');
            });

            // Copy back the values
            DB::statement('UPDATE email_logs SET status = status_new');

            Schema::table('email_logs', function (Blueprint $table) {
                $table->dropColumn('status_new');
            });

            // Recreate the index
            Schema::table('email_logs', function (Blueprint $table) {
                $table->index(['status', 'created_at'], 'idx_status_created');
            });
        } else {
            // For MySQL/PostgreSQL
            DB::statement("ALTER TABLE email_logs MODIFY COLUMN status ENUM('pending', 'sent', 'delivered', 'failed', 'bounced', 'cancelled') DEFAULT 'pending'");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (config('database.default') === 'sqlite') {
            Schema::table('email_logs', function (Blueprint $table) {
                $table->string('status_new', 20)->nullable();
            });

            DB::statement('UPDATE email_logs SET status_new = status');

            Schema::table('email_logs', function (Blueprint $table) {
                $table->dropColumn('status');
            });

            Schema::table('email_logs', function (Blueprint $table) {
                $table->enum('status', ['pending', 'sent', 'failed', 'bounced', 'cancelled'])
                    ->default('pending')
                    ->after('subject');
            });

            DB::statement('UPDATE email_logs SET status = status_new WHERE status_new != "delivered"');

            Schema::table('email_logs', function (Blueprint $table) {
                $table->dropColumn('status_new');
            });
        } else {
            DB::statement("ALTER TABLE email_logs MODIFY COLUMN status ENUM('pending', 'sent', 'failed', 'bounced', 'cancelled') DEFAULT 'pending'");
        }
    }
};