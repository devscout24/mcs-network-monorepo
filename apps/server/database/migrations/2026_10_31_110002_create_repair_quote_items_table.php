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
        Schema::create('repair_quote_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('repair_quote_id')->constrained('repair_quotes')->cascadeOnDelete();
            $table->string('type', 20)->index(); // 'part', 'delivery', 'labour'
            $table->string('description');
            
            // For parts & delivery:
            $table->decimal('cost_price', 10, 2)->nullable(); // Trade cost before VAT
            $table->decimal('markup_percentage', 5, 2)->nullable(); // e.g. 50.00% or 25.00%
            $table->decimal('sell_price', 10, 2)->nullable(); // Price presented to customer
            $table->string('receipt_url')->nullable(); // Uploaded receipt/invoice
            
            // For labour:
            $table->decimal('hours', 5, 2)->nullable(); // e.g. 1.50
            $table->decimal('hourly_rate', 10, 2)->nullable()->default(80.00); // Standard £80/hr
            
            // Total for this line (customer price before VAT)
            $table->decimal('total_price', 10, 2)->default(0.00);
            $table->unsignedInteger('sort_order')->default(0);
            
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('repair_quote_items');
    }
};

