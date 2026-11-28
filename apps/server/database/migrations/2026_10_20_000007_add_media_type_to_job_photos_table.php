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
        Schema::table('job_photos', function (Blueprint $table) {
            $table->string('media_type', 10)->default('photo')->after('job_id'); // photo | video
            $table->unsignedInteger('duration_seconds')->nullable()->after('mime_type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('job_photos', function (Blueprint $table) {
            $table->dropColumn(['media_type', 'duration_seconds']);
        });
    }
};
