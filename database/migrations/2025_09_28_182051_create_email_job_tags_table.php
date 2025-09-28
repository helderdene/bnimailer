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
        Schema::create('email_job_tags', function (Blueprint $table) {
            $table->id();
            $table->string('job_id');
            $table->foreignId('event_id')->nullable()->constrained('events')->onDelete('cascade');
            $table->enum('campaign_type', ['pre-event-5d', 'pre-event-1d', 'post-event', 'follow-up']);
            $table->enum('priority', ['low', 'normal', 'high', 'critical'])->default('normal');
            $table->timestamp('tagged_at')->useCurrent();

            $table->index('job_id');
            $table->index('event_id');
            $table->index('campaign_type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('email_job_tags');
    }
};