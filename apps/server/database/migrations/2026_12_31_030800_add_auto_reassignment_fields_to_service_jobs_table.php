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
        Schema::table('service_jobs', function (Blueprint $table) {
            $table->string('referred_unavailable_reason')->nullable()->after('referred_engineer_id');
            $table->timestamp('auto_reassigned_at')->nullable()->after('referred_unavailable_reason');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('service_jobs', function (Blueprint $table) {
            $table->dropColumn(['referred_unavailable_reason', 'auto_reassigned_at']);
        });
    }
};
