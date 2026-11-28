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
        Schema::table('job_checklist_responses', function (Blueprint $table) {
            $table->foreignId('job_inspection_id')->nullable()->after('job_id')->constrained()->cascadeOnDelete();
            $table->foreignId('inspection_item_id')->nullable()->after('service_checklist_id')->constrained()->nullOnDelete();
            $table->string('photo_path')->nullable()->after('notes');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('job_checklist_responses', function (Blueprint $table) {
            $table->dropForeign(['job_inspection_id']);
            $table->dropColumn('job_inspection_id');
            $table->dropForeign(['inspection_item_id']);
            $table->dropColumn('inspection_item_id');
            $table->dropColumn('photo_path');
        });
    }
};
