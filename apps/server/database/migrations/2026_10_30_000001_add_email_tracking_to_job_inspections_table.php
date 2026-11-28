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
        Schema::table('job_inspections', function (Blueprint $table) {
            $table->timestamp('last_emailed_at')->nullable()->after('pdf_path');
            $table->string('last_emailed_to')->nullable()->after('last_emailed_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('job_inspections', function (Blueprint $table) {
            $table->dropColumn(['last_emailed_at', 'last_emailed_to']);
        });
    }
};

