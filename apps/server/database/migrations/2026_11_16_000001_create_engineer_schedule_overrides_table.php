<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('engineer_schedule_overrides', function (Blueprint $table) {
            $table->id();
            $table->foreignId('engineer_id')->constrained('engineers')->cascadeOnDelete();
            $table->date('date')->index();
            $table->string('start_time', 8)->default('08:00');
            $table->string('end_time', 8)->default('18:00');
            $table->boolean('is_available')->default(true);
            $table->timestamps();

            $table->unique(['engineer_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('engineer_schedule_overrides');
    }
};
