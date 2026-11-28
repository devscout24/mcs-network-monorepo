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
        Schema::create('service_jobs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->foreignId('engineer_id')->nullable()->constrained('engineers')->nullOnDelete();
            $table->string('status')->default('new')->index(); // 'new', 'accepted', 'in_progress', 'completed', 'declined', 'cancelled'
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->text('engineer_notes')->nullable();
            $table->text('decline_reason')->nullable();
            $table->timestamps();
        });

        Schema::create('job_checklist_responses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_id')->constrained('service_jobs')->cascadeOnDelete();
            $table->foreignId('service_checklist_id')->nullable()->constrained('service_checklists')->nullOnDelete();
            $table->string('section');
            $table->string('item_name');
            $table->string('status')->default('pass'); // 'pass', 'fail', 'advisory', 'na'
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('job_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_id')->constrained('service_jobs')->cascadeOnDelete();
            $table->string('photo_url');
            $table->string('caption')->nullable();
            $table->integer('file_size')->nullable(); // in bytes
            $table->string('mime_type', 50)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('job_photos');
        Schema::dropIfExists('job_checklist_responses');
        Schema::dropIfExists('service_jobs');
    }
};
