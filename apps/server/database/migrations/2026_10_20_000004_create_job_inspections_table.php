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
        Schema::create('job_inspections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_id')->constrained('service_jobs')->cascadeOnDelete();
            $table->foreignId('inspection_form_id')->constrained();
            $table->string('status', 20)->default('draft')->index();  // draft | submitted

            // Header, entered once, carried to all sheets
            $table->string('vin')->nullable();
            $table->string('mileage')->nullable();
            $table->string('registration')->nullable();
            $table->string('job_reference')->nullable();
            $table->string('testing_technician_name')->nullable();    // caravan chassis section

            // Finalisation
            $table->string('eicr', 10)->nullable();                   // yes | no | na
            $table->json('observations')->nullable();                 // [{text, repaired}] max 10
            $table->json('handover_checks')->nullable();              // {index: true|'N/A'}
            $table->json('test_readings')->nullable();                // {key: value|'N/A'}
            $table->json('safety_dates')->nullable();                 // {smoke|co|ext: date|'N/A'}
            $table->json('tyres')->nullable();                        // {"age:0": "...", "notfitted:1": true}
            $table->json('torque')->nullable();                       // {torque, tsig, tname, tsig2, tname2}

            // Damp
            $table->text('damp_comments')->nullable();
            $table->json('meter_conditions')->nullable();             // {calibration, weather, temperature, meter_model}

            $table->timestamp('started_at')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamps();

            $table->unique('job_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('job_inspections');
    }
};
