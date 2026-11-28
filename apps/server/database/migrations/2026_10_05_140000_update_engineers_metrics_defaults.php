<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use App\Models\Engineer;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('engineers', function (Blueprint $table) {
            $table->decimal('acceptance_rate', 5, 2)->default(0.00)->change();
            $table->decimal('on_time_rate', 5, 2)->default(0.00)->change();
            $table->decimal('average_rating', 3, 2)->default(0.00)->change();
        });

        // Synchronize all existing engineers to reflect actual metrics instead of default 5.00/100%
        foreach (Engineer::all() as $engineer) {
            $engineer->syncPerformanceMetrics();
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('engineers', function (Blueprint $table) {
            $table->decimal('acceptance_rate', 5, 2)->default(100.00)->change();
            $table->decimal('on_time_rate', 5, 2)->default(100.00)->change();
            $table->decimal('average_rating', 3, 2)->default(5.00)->change();
        });
    }
};
