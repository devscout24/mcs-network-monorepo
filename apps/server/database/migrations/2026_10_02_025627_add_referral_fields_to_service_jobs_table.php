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
            $table->boolean('is_referral')->default(false)->after('status');
            $table->boolean('is_flyer_booking')->default(false)->after('is_referral');
            $table->foreignId('referred_engineer_id')->nullable()->after('is_flyer_booking')->constrained('engineers')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('service_jobs', function (Blueprint $table) {
            $table->dropForeign(['referred_engineer_id']);
            $table->dropColumn(['is_referral', 'is_flyer_booking', 'referred_engineer_id']);
        });
    }
};
