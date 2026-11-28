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
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 30)->unique(); // e.g. "MCS-2026-7841"
            $table->string('customer_name');
            $table->string('customer_email')->index();
            $table->string('customer_phone');
            $table->string('customer_address');
            $table->string('customer_city')->nullable();
            $table->string('customer_postcode', 15)->index();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->date('preferred_date');
            $table->string('preferred_time_slot')->nullable(); // e.g. "Morning (08:00 - 12:00)", "Afternoon (12:00 - 16:00)"
            $table->text('notes')->nullable();
            $table->decimal('total_amount', 10, 2)->default(0.00);
            $table->decimal('deposit_amount', 10, 2)->default(0.00);
            $table->string('payment_status')->default('pending')->index(); // 'pending', 'authorized', 'captured', 'refunded', 'failed'
            $table->string('status')->default('pending')->index(); // 'pending', 'assigned', 'confirmed', 'in_progress', 'completed', 'cancelled'
            $table->string('stripe_payment_intent_id')->nullable()->index();
            $table->timestamps();
        });

        Schema::create('booking_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->foreignId('service_id')->constrained()->cascadeOnDelete();
            $table->decimal('price_at_booking', 10, 2)->default(0.00);
            $table->timestamps();
        });

        Schema::create('vehicles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->string('vehicle_type')->default('motorhome'); // 'motorhome', 'caravan', 'campervan'
            $table->string('make')->nullable(); // e.g. "Auto-Trail", "Swift"
            $table->string('model')->nullable(); // e.g. "Tracker EKS"
            $table->string('year', 10)->nullable();
            $table->string('registration_number', 20)->nullable(); // License plate
            $table->string('current_location_type')->default('home'); // 'home', 'storage_facility', 'campsite', 'other'
            $table->text('site_location_notes')->nullable(); // Gate codes, pitch number, parking instructions
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('vehicles');
        Schema::dropIfExists('booking_items');
        Schema::dropIfExists('bookings');
    }
};
