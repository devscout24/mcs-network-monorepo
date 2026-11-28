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
        Schema::create('engineers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('service_area')->nullable(); // e.g. "Leeds & West Yorkshire"
            $table->integer('service_radius_miles')->default(25);
            $table->string('postcode', 15)->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->json('qualifications')->nullable(); // Array of certifications: ["Gas Safe", "NCC", "DBS Checked", "Public Liability Insurance"]
            $table->date('insurance_expiry')->nullable();
            $table->boolean('is_available')->default(true)->index();
            $table->decimal('acceptance_rate', 5, 2)->default(100.00);
            $table->decimal('on_time_rate', 5, 2)->default(100.00);
            $table->decimal('average_rating', 3, 2)->default(5.00);
            $table->integer('jobs_completed')->default(0);
            $table->timestamps();
        });

        Schema::create('engineer_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('engineer_id')->constrained()->cascadeOnDelete();
            $table->tinyInteger('day_of_week'); // 0 = Sunday, 1 = Monday, ..., 6 = Saturday
            $table->time('start_time')->default('08:00');
            $table->time('end_time')->default('17:00');
            $table->boolean('is_available')->default(true);
            $table->timestamps();

            $table->unique(['engineer_id', 'day_of_week']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('engineer_schedules');
        Schema::dropIfExists('engineers');
    }
};
