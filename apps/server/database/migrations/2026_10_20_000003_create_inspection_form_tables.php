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
        Schema::create('inspection_forms', function (Blueprint $table) {
            $table->id();
            $table->string('key', 20)->unique();         // motorhome | caravan
            $table->string('name');
            $table->text('footer_text');
            $table->text('technician_notice');
            $table->text('finalisation_disclaimer');
            $table->text('fire_safety_disclaimer');
            $table->text('damp_please_note');
            $table->text('red_banner')->nullable();      // caravan only
            $table->boolean('has_mileage')->default(true);
            $table->boolean('has_registration')->default(true);
            $table->boolean('has_tyres_torque')->default(false);
            $table->timestamps();
        });

        Schema::create('inspection_sections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inspection_form_id')->constrained()->cascadeOnDelete();
            $table->string('key', 20);                   // under, elec, gas, water, body, vent, fire, chas
            $table->string('name');
            $table->text('note')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['inspection_form_id', 'key']);
        });

        Schema::create('inspection_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inspection_section_id')->constrained()->cascadeOnDelete();
            $table->text('label');
            $table->string('response_type', 10)->default('pf_nar'); // pf_nar | yes_no
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('inspection_items');
        Schema::dropIfExists('inspection_sections');
        Schema::dropIfExists('inspection_forms');
    }
};
