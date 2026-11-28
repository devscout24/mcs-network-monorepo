<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Drops service_checklists table and cleans up job_checklist_responses column.
     */
    public function up(): void
    {
        if (Schema::hasTable('job_checklist_responses') && Schema::hasColumn('job_checklist_responses', 'service_checklist_id')) {
            Schema::table('job_checklist_responses', function (Blueprint $table) {
                // Drop foreign key if not sqlite or handle gracefully
                try {
                    $table->dropForeign(['service_checklist_id']);
                } catch (\Throwable $e) {
                    // Ignore if FK doesn't exist
                }
                $table->dropColumn('service_checklist_id');
            });
        }

        Schema::dropIfExists('service_checklists');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (!Schema::hasTable('service_checklists')) {
            Schema::create('service_checklists', function (Blueprint $table) {
                $table->id();
                $table->foreignId('service_id')->constrained()->cascadeOnDelete();
                $table->string('section')->default('General Inspection');
                $table->string('item_name');
                $table->text('description')->nullable();
                $table->boolean('is_required')->default(true);
                $table->integer('sort_order')->default(0);
                $table->timestamps();
            });
        }

        if (Schema::hasTable('job_checklist_responses') && !Schema::hasColumn('job_checklist_responses', 'service_checklist_id')) {
            Schema::table('job_checklist_responses', function (Blueprint $table) {
                $table->foreignId('service_checklist_id')->nullable()->constrained('service_checklists')->nullOnDelete();
            });
        }
    }
};
