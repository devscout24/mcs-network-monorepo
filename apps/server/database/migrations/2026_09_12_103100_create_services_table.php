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
        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // e.g. "Habitation Checks"
            $table->string('slug')->unique(); // e.g. "habitation-checks"
            $table->text('short_description')->nullable();
            $table->longText('description')->nullable();
            $table->decimal('price_from', 8, 2)->default(0.00);
            $table->boolean('price_is_tbc')->default(false);
            $table->integer('duration_minutes')->default(120);
            $table->string('icon')->nullable(); // icon identifier or image URL
            $table->json('features')->nullable(); // bullet points for the service
            $table->boolean('is_active')->default(true)->index();
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('service_checklists', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_id')->constrained()->cascadeOnDelete();
            $table->string('section'); // e.g. "Gas System", "Water System", "Electrical 12V/230V", "Bodywork & Damp"
            $table->string('item_name'); // e.g. "LPG gas tightness test"
            $table->text('description')->nullable();
            $table->boolean('is_required')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('service_checklists');
        Schema::dropIfExists('services');
    }
};
