<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Updates all existing services with positive price_from to have price_is_tbc = false.
     */
    public function up(): void
    {
        DB::table('services')
            ->where('price_from', '>', 0)
            ->update(['price_is_tbc' => false]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // No-op
    }
};
