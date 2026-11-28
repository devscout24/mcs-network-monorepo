<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $inspectionSlugs = [
            'motorhome-habitation-check',
            'caravan-servicing',
            'gas-safety-checks',
            'electrical-checks',
            'water-damp-checks',
        ];

        DB::table('services')
            ->whereIn('slug', $inspectionSlugs)
            ->update(['inspection_form' => 'by_vehicle']);

        DB::table('services')
            ->where('slug', 'repairs')
            ->update(['inspection_form' => 'none']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // No-op
    }
};

