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
        // Check if clients table exists, if not create it
        if (! Schema::hasTable('clients')) {
            Schema::create('clients', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('email');
                $table->foreignId('event_id')->constrained()->onDelete('cascade');
                $table->timestamp('registration_date')->useCurrent();
                $table->enum('attendance_status', ['pending', 'attended', 'did_not_attend'])->default('pending');
                $table->text('notes')->nullable();
                $table->softDeletes();
                $table->timestamps();

                // Unique constraint: email unique per event
                $table->unique(['email', 'event_id']);
                // Indexes
                $table->index('email');
                $table->index('attendance_status');
            });
        } else {
            // If table exists, add new columns
            Schema::table('clients', function (Blueprint $table) {
                if (! Schema::hasColumn('clients', 'event_id')) {
                    $table->foreignId('event_id')->nullable()->constrained()->onDelete('cascade');
                }
                if (! Schema::hasColumn('clients', 'registration_date')) {
                    $table->timestamp('registration_date')->nullable()->useCurrent();
                }
                if (! Schema::hasColumn('clients', 'attendance_status')) {
                    $table->enum('attendance_status', ['pending', 'attended', 'did_not_attend'])->default('pending');
                }
                if (! Schema::hasColumn('clients', 'notes')) {
                    $table->text('notes')->nullable();
                }
                if (! Schema::hasColumn('clients', 'deleted_at')) {
                    $table->softDeletes();
                }

                // Add unique constraint if it doesn't exist
                $table->unique(['email', 'event_id'], 'clients_email_event_unique');
                // Add indexes
                $table->index('email', 'clients_email_index');
                $table->index('attendance_status', 'clients_attendance_status_index');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('clients')) {
            Schema::table('clients', function (Blueprint $table) {
                // Drop indexes first
                $table->dropIndex('clients_email_event_unique');
                $table->dropIndex('clients_email_index');
                $table->dropIndex('clients_attendance_status_index');

                // Drop foreign key and column
                $table->dropForeign(['event_id']);
                $table->dropColumn([
                    'event_id',
                    'registration_date',
                    'attendance_status',
                    'notes',
                    'deleted_at',
                ]);
            });
        }
    }
};
