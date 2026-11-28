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
        Schema::create('repair_appointments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_id')->constrained('service_jobs')->cascadeOnDelete();
            $table->foreignId('repair_quote_id')->nullable()->constrained('repair_quotes')->nullOnDelete();
            $table->date('scheduled_date')->index();
            $table->string('time_slot', 30)->default('morning'); // 'morning' (08:00 - 12:00) or 'afternoon' (12:00 - 16:00)
            $table->string('status', 30)->default('scheduled'); // 'scheduled', 'completed', 'rescheduled'
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('repair_appointments');
    }
};

