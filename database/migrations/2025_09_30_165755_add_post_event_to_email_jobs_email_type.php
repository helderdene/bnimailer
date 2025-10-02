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
        // For MySQL, we need to alter the ENUM column to include 'post_event'
        DB::statement("ALTER TABLE email_jobs MODIFY COLUMN email_type ENUM('welcome', 'reminder', 'success', 'no_show', 'follow_up', 'post_event') NOT NULL");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Revert to original ENUM values
        DB::statement("ALTER TABLE email_jobs MODIFY COLUMN email_type ENUM('welcome', 'reminder', 'success', 'no_show', 'follow_up') NOT NULL");
    }
};
