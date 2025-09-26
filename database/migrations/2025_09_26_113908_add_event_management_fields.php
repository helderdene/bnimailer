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
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->date('event_date');
            $table->time('event_time');
            $table->string('timezone', 50)->default('America/New_York');
            $table->text('meeting_link');
            $table->text('description')->nullable();
            $table->enum('status', ['active', 'cancelled', 'completed'])->default('active');
            $table->boolean('attendance_updated')->default(false);
            $table->timestamp('attendance_updated_at')->nullable();
            $table->integer('max_participants')->nullable();
            $table->timestamps();

            // Indexes for performance
            $table->index('event_date');
            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('events');
    }
};
