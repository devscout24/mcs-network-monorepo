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
        // 1. Composite index for engineer earnings filtered by status
        Schema::table('earnings', function (Blueprint $table) {
            $table->index(['engineer_id', 'status'], 'earnings_engineer_status_idx');
        });

        // 2. Composite index for service jobs filtered by engineer and status
        Schema::table('service_jobs', function (Blueprint $table) {
            $table->index(['engineer_id', 'status'], 'service_jobs_engineer_status_idx');
        });

        // 3. Composite index for bookings filtered by status and ordered by date
        Schema::table('bookings', function (Blueprint $table) {
            $table->index(['status', 'created_at'], 'bookings_status_created_at_idx');
        });

        // 4. Composite index for payout requests filtered by engineer and status
        Schema::table('payout_requests', function (Blueprint $table) {
            $table->index(['engineer_id', 'status'], 'payout_requests_engineer_status_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('payout_requests', function (Blueprint $table) {
            $table->dropIndex('payout_requests_engineer_status_idx');
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->dropIndex('bookings_status_created_at_idx');
        });

        Schema::table('service_jobs', function (Blueprint $table) {
            $table->dropIndex('service_jobs_engineer_status_idx');
        });

        Schema::table('earnings', function (Blueprint $table) {
            $table->dropIndex('earnings_engineer_status_idx');
        });
    }
};
