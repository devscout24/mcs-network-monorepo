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
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->string('stripe_payment_intent_id', 100)->nullable()->index();
            $table->decimal('amount', 10, 2)->default(0.00);
            $table->string('currency', 10)->default('gbp');
            $table->string('status', 30)->default('pending')->index(); // pending, authorized, captured, refunded, failed, canceled
            $table->decimal('captured_amount', 10, 2)->nullable();
            $table->decimal('refunded_amount', 10, 2)->nullable();
            $table->text('failure_message')->nullable();
            $table->string('idempotency_key', 100)->nullable()->index();
            $table->json('metadata')->nullable();
            $table->timestamps();
        });

        Schema::create('stripe_events', function (Blueprint $table) {
            $table->id();
            $table->string('event_id', 100)->unique();
            $table->string('event_type', 100)->index();
            $table->timestamp('processed_at')->useCurrent();
            $table->json('payload')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stripe_events');
        Schema::dropIfExists('payments');
    }
};
