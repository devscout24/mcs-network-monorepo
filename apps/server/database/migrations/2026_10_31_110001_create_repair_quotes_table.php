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
        Schema::create('repair_quotes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_id')->constrained('service_jobs')->cascadeOnDelete();
            $table->unsignedInteger('version')->default(1);
            $table->string('quote_reference', 50)->index(); // e.g. Q-20487-1
            $table->string('token', 64)->unique(); // Secure token for customer guest access
            $table->string('status', 30)->default('draft')->index(); // 'draft', 'sent', 'declined', 'paid', 'expired'
            $table->text('customer_declined_reason')->nullable();
            
            // Financial amounts
            $table->decimal('parts_subtotal', 10, 2)->default(0.00); // Trade cost before markup
            $table->decimal('parts_customer_subtotal', 10, 2)->default(0.00); // Marked-up parts
            $table->decimal('delivery_subtotal', 10, 2)->default(0.00); // Carriage at cost
            $table->decimal('labour_subtotal', 10, 2)->default(0.00); // Labour at £80/hr
            $table->decimal('subtotal', 10, 2)->default(0.00); // Customer subtotal before VAT
            $table->decimal('vat_amount', 10, 2)->default(0.00); // 20% VAT
            $table->decimal('total_amount', 10, 2)->default(0.00); // Total payable by customer (e.g. £491.80)
            $table->decimal('engineer_earnings', 10, 2)->default(0.00); // Parts share + labour after platform fee
            
            // Acceptance & Payment details
            $table->timestamp('valid_until')->nullable(); // 30-day validity
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('declined_at')->nullable();
            $table->timestamp('accepted_at')->nullable();
            $table->string('signed_name')->nullable();
            $table->string('payment_intent_id')->nullable();
            $table->string('invoice_reference', 50)->nullable()->index(); // e.g. INV-20487-1
            
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('repair_quotes');
    }
};

