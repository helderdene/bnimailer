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
        // Get first user for existing data migration
        $firstUser = DB::table('users')->first();
        $defaultUserId = $firstUser ? $firstUser->id : 1;

        Schema::table('email_jobs', function (Blueprint $table) {
            // Add user_id column after id (nullable first)
            $table->foreignId('user_id')
                  ->nullable()
                  ->after('id')
                  ->constrained('users')
                  ->cascadeOnDelete();

            // Add indexes for performance
            $table->index(['user_id', 'scheduled_date']);
            $table->index(['user_id', 'status']);
        });

        // Migrate existing data
        if (DB::table('email_jobs')->count() > 0) {
            DB::table('email_jobs')->update(['user_id' => $defaultUserId]);
        }

        // Make user_id NOT NULL
        Schema::table('email_jobs', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable(false)->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('email_jobs', function (Blueprint $table) {
            $table->dropIndex(['user_id', 'scheduled_date']);
            $table->dropIndex(['user_id', 'status']);
            $table->dropForeign(['user_id']);
            $table->dropColumn('user_id');
        });
    }
};