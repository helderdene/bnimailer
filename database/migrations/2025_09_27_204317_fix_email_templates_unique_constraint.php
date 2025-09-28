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
        // Drop the incorrect unique constraint if it exists
        try {
            Schema::table('email_templates', function (Blueprint $table) {
                $table->dropUnique(['type', 'is_default']);
            });
        } catch (\Exception $e) {
            // Constraint might not exist yet
        }

        // Add a partial unique index (only when is_default = true)
        // This ensures only one default template per type
        if (config('database.default') === 'sqlite') {
            DB::statement('CREATE UNIQUE INDEX idx_one_default_per_type ON email_templates(type) WHERE is_default = 1');
        } elseif (config('database.default') === 'pgsql') {
            DB::statement('CREATE UNIQUE INDEX idx_one_default_per_type ON email_templates(type) WHERE is_default = true');
        } else {
            // MySQL doesn't support partial indexes with WHERE clause
            // We'll have to enforce this at the application level
            // Just add a regular index for performance
            Schema::table('email_templates', function (Blueprint $table) {
                $table->index(['type', 'is_default'], 'idx_type_default');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Drop the partial unique index
        if (config('database.default') === 'sqlite' || config('database.default') === 'pgsql') {
            DB::statement('DROP INDEX IF EXISTS idx_one_default_per_type');
        } else {
            Schema::table('email_templates', function (Blueprint $table) {
                $table->dropIndex('idx_type_default');
            });
        }

        // Re-add the original constraint
        Schema::table('email_templates', function (Blueprint $table) {
            $table->unique(['type', 'is_default']);
        });
    }
};