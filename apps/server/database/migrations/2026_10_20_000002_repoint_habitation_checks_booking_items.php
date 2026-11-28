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
        $oldService = DB::table('services')->where('slug', 'habitation-checks')->first();

        if ($oldService) {
            // Ensure motorhome and caravan services exist
            $motorhomeServiceId = DB::table('services')->where('slug', 'motorhome-habitation-check')->value('id');
            if (!$motorhomeServiceId) {
                $motorhomeServiceId = DB::table('services')->insertGetId([
                    'name' => 'Motorhome Habitation Check',
                    'slug' => 'motorhome-habitation-check',
                    'subtitle' => 'Complete peace-of-mind inspection for motorhomes & campervans',
                    'short_description' => 'Full habitation check carried out to industry standards for peace of mind.',
                    'description' => 'A full habitation check is crucial for warranty compliance, safety, and peace of mind. Our certified mobile engineers test all gas appliances, electrical systems, water circuits, and perform an extensive damp ingress survey.',
                    'price_from' => 260.00,
                    'price_is_tbc' => false,
                    'duration_minutes' => 180,
                    'icon' => '/assets/services/habitation.svg',
                    'is_system' => true,
                    'inspection_form' => 'by_vehicle',
                    'is_active' => true,
                    'is_featured' => true,
                    'sort_order' => 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            $caravanServiceId = DB::table('services')->where('slug', 'caravan-servicing')->value('id');
            if (!$caravanServiceId) {
                $caravanServiceId = DB::table('services')->insertGetId([
                    'name' => 'Caravan Servicing',
                    'slug' => 'caravan-servicing',
                    'subtitle' => 'Tourer annual service & damp inspection',
                    'short_description' => 'Full caravan servicing including chassis, running gear, and damp testing to AWS standards.',
                    'description' => 'Comprehensive annual service for touring caravans. Certified mobile engineers inspect chassis, running gear, braking system, tyres, gas, electrical, water, and full damp testing.',
                    'price_from' => 260.00,
                    'price_is_tbc' => false,
                    'duration_minutes' => 180,
                    'icon' => '/assets/services/habitation.svg',
                    'is_system' => true,
                    'inspection_form' => 'by_vehicle',
                    'is_active' => true,
                    'is_featured' => true,
                    'sort_order' => 2,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            // Re-point booking_items that reference the old service
            $bookingItems = DB::table('booking_items')
                ->where('service_id', $oldService->id)
                ->get();

            foreach ($bookingItems as $item) {
                $vehicle = DB::table('vehicles')->where('booking_id', $item->booking_id)->first();
                $targetServiceId = ($vehicle && strtolower($vehicle->vehicle_type) === 'caravan')
                    ? $caravanServiceId
                    : $motorhomeServiceId;

                DB::table('booking_items')
                    ->where('id', $item->id)
                    ->update(['service_id' => $targetServiceId]);
            }

            // Clean up checklists for old service
            DB::table('service_checklists')->where('service_id', $oldService->id)->delete();

            // Safely delete old service
            DB::table('services')->where('id', $oldService->id)->delete();
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Reversible data migration not required as services are locked
    }
};
