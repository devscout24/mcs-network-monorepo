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
        Schema::create('repair_proofs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_id')->constrained('service_jobs')->cascadeOnDelete();
            $table->foreignId('repair_quote_id')->nullable()->constrained('repair_quotes')->nullOnDelete();
            $table->string('video_url')->nullable();
            $table->json('photos')->nullable();
            $table->boolean('customer_confirmed')->default(false);
            $table->text('engineer_notes')->nullable();
            $table->text('admin_notes')->nullable();
            $table->timestamp('signed_off_at')->nullable();
            $table->foreignId('signed_off_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('repair_proofs');
    }
};

