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
        // Drop the existing email_templates table if it exists
        // and recreate it with user isolation support
        Schema::dropIfExists('email_templates');

        Schema::create('email_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')
                  ->constrained('users')
                  ->cascadeOnDelete();
            $table->foreignId('default_template_id')
                  ->nullable()
                  ->constrained('email_template_defaults')
                  ->nullOnDelete();
            $table->string('name');
            $table->string('slug');
            $table->string('type', 50);
            $table->string('subject', 500);
            $table->text('body');
            $table->json('variables')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            // Indexes
            $table->unique(['user_id', 'slug'], 'email_templates_user_slug_unique');
            $table->index(['user_id', 'type']);
            $table->index(['user_id', 'is_active']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('email_templates');
    }
};