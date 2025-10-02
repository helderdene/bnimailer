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
        Schema::table('users', function (Blueprint $table) {
            // Add password field if it doesn't exist
            if (!Schema::hasColumn('users', 'password')) {
                $table->string('password')->nullable()->after('email');
            }

            // Add email_verified_at if it doesn't exist
            if (!Schema::hasColumn('users', 'email_verified_at')) {
                $table->timestamp('email_verified_at')->nullable()->after('password');
            }

            // Drop workos_id column if it exists
            if (Schema::hasColumn('users', 'workos_id')) {
                // Drop unique index first if it exists
                $table->dropUnique(['workos_id']);
                $table->dropColumn('workos_id');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Add workos_id back
            if (!Schema::hasColumn('users', 'workos_id')) {
                $table->string('workos_id')->nullable()->after('email');
            }

            // Remove password field
            if (Schema::hasColumn('users', 'password')) {
                $table->dropColumn('password');
            }

            // Remove email_verified_at field
            if (Schema::hasColumn('users', 'email_verified_at')) {
                $table->dropColumn('email_verified_at');
            }
        });
    }
};
