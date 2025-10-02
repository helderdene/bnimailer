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
        Schema::create('email_template_defaults', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('subject');
            $table->text('body');
            $table->enum('type', [
                'reminder_5_days',
                'reminder_1_day',
                'attendance_yes',
                'attendance_no',
                'follow_up'
            ]);
            $table->json('variables')->nullable();
            $table->text('description')->nullable();
            $table->timestamps();

            // Unique constraint on type
            $table->unique('type');
            // Index for quick lookups
            $table->index('type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('email_template_defaults');
    }
};