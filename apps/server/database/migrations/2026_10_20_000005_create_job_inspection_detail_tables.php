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
        Schema::create('job_signatures', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_inspection_id')->constrained()->cascadeOnDelete();
            $table->string('role', 20);              // engineer | customer | mcs (mcs reserved, unused)
            $table->string('signature_path');
            $table->string('signed_by_name')->nullable();
            $table->timestamp('signed_at');
            $table->timestamps();
            $table->unique(['job_inspection_id', 'role']);
        });

        Schema::create('job_damp_readings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_inspection_id')->constrained()->cascadeOnDelete();
            $table->string('view', 20)->index();     // front|rear|nearside|offside|ceiling|floor
            $table->decimal('x', 8, 4);              // 0..1 normalised against the SVG viewBox
            $table->decimal('y', 8, 4);
            $table->unsignedTinyInteger('value');    // 0..99
            $table->string('band', 10);              // green|amber|orange|red
            $table->timestamps();
        });

        Schema::create('job_damp_icons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_inspection_id')->constrained()->cascadeOnDelete();
            $table->string('view', 20)->index();
            $table->string('type', 20);              // window|windowsq|ac|acsq|fan|toilet|shower|notest
            $table->decimal('x', 8, 4);
            $table->decimal('y', 8, 4);
            $table->unsignedSmallInteger('rotation')->default(0);   // 0..359
            $table->decimal('scale', 4, 2)->default(1.00);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('job_damp_icons');
        Schema::dropIfExists('job_damp_readings');
        Schema::dropIfExists('job_signatures');
    }
};
