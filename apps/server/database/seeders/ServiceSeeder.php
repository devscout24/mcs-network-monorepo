<?php

namespace Database\Seeders;

use App\Models\BookingItem;
use App\Models\Service;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ServiceSeeder extends Seeder
{
    /**
     * Seeds the exact 6 locked platform services defined in INSPECTION_BUILD_SPEC §5.12.
     * Idempotent on slug.
     */
    public function run(): void
    {
        $services = [
            [
                'name' => 'Motorhome Habitation Check',
                'slug' => 'motorhome-habitation-check',
                'subtitle' => 'Complete peace-of-mind inspection for motorhomes & campervans',
                'short_description' => 'Full habitation check carried out to industry standards for peace of mind.',
                'description' => 'A full habitation check is crucial for warranty compliance, safety, and peace of mind. Our certified mobile engineers test all gas appliances, electrical systems, water circuits, and perform an extensive damp ingress survey.',
                'price_from' => 260.00,
                'price_is_tbc' => false,
                'duration_minutes' => 180,
                'icon' => '/assets/services/habitation.svg',
                'image' => null,
                'is_featured' => true,
                'is_active' => true,
                'is_system' => true,
                'inspection_form' => 'by_vehicle',
                'button_text' => 'Book This Service',
                'sort_order' => 1,
                'features' => [
                    'Damp, gas & electrical checks',
                    'Water system inspection',
                    'Full condition report',
                ],
            ],
            [
                'name' => 'Caravan Servicing',
                'slug' => 'caravan-servicing',
                'subtitle' => 'Tourer annual service & damp inspection',
                'short_description' => 'Full caravan servicing including chassis, running gear, and damp testing to Approved Workshop Scheme (AWS) standards.',
                'description' => 'Comprehensive annual service for touring caravans. Certified mobile engineers inspect chassis, running gear, braking system, tyres, gas, electrical, water, and full damp testing.',
                'price_from' => 260.00,
                'price_is_tbc' => false,
                'duration_minutes' => 180,
                'icon' => '/assets/services/habitation.svg',
                'image' => null,
                'is_featured' => true,
                'is_active' => true,
                'is_system' => true,
                'inspection_form' => 'by_vehicle',
                'button_text' => 'Book This Service',
                'sort_order' => 2,
                'features' => [
                    'Chassis & running gear inspection',
                    'Damp, gas & electrical checks',
                    'Full condition report',
                ],
            ],
            [
                'name' => 'Twin Axle Caravan Servicing',
                'slug' => 'twin-axle-caravan-servicing',
                'subtitle' => 'Twin axle tourer annual service & damp inspection',
                'short_description' => 'Full servicing for twin axle caravans including chassis, running gear and damp testing.',
                'description' => 'Comprehensive annual service for twin axle touring caravans. Price and text are editable in Admin > Services.',
                'price_from' => 320.00,
                'price_is_tbc' => false,
                'duration_minutes' => 240,
                'icon' => '/assets/services/habitation.svg',
                'image' => null,
                'is_featured' => false,
                'is_active' => true,
                'is_system' => true,
                'inspection_form' => 'by_vehicle',
                'button_text' => 'Book This Service',
                'sort_order' => 3,
                'features' => ['Both axles & running gear inspection', 'Damp, gas & electrical checks', 'Full condition report'],
            ],
            [
                'name' => 'Gas Safety Checks',
                'slug' => 'gas-safety-checks',
                'subtitle' => 'Certified appliance testing',
                'short_description' => 'Gas appliance testing and certification for safety and compliance.',
                'description' => 'Specialist gas inspection ensuring full compliance with UK safety codes. Essential for touring safety and required for commercial hire/rental motorhomes and caravans.',
                'price_from' => 0.00,
                'price_is_tbc' => true,
                'duration_minutes' => 90,
                'icon' => '/assets/services/gas-safety.svg',
                'image' => null,
                'is_featured' => false,
                'is_active' => true,
                'is_system' => true,
                'inspection_form' => 'by_vehicle',
                'button_text' => 'Book This Service',
                'sort_order' => 3,
                'features' => [
                    'Gas Safe registered engineer',
                    'Appliance inspection',
                    'Safety certificate',
                ],
            ],
            [
                'name' => 'Electrical Checks',
                'slug' => 'electrical-checks',
                'subtitle' => 'Full system inspection',
                'short_description' => 'Electrical system inspections and fault-finding by qualified engineers.',
                'description' => 'Full 12V leisure and 230V mains electrical condition report, battery health test, inverter check, and appliance safety verification.',
                'price_from' => 0.00,
                'price_is_tbc' => true,
                'duration_minutes' => 90,
                'icon' => '/assets/services/electrical.svg',
                'image' => null,
                'is_featured' => false,
                'is_active' => true,
                'is_system' => true,
                'inspection_form' => 'by_vehicle',
                'button_text' => 'Book This Service',
                'sort_order' => 4,
                'features' => [
                    'Wiring inspection',
                    'Appliance safety testing',
                    'Fault diagnosis',
                ],
            ],
            [
                'name' => 'Water & Damp Checks',
                'slug' => 'water-damp-checks',
                'subtitle' => 'Protect your investment',
                'short_description' => 'Water system checks and damp testing to protect your investment.',
                'description' => 'Water ingress is the #1 threat to leisure vehicles. We utilize calibrated electronic pin and non-invasive moisture meters across all structural joints, wallboards, and ceilings.',
                'price_from' => 0.00,
                'price_is_tbc' => true,
                'duration_minutes' => 90,
                'icon' => '/assets/services/water-damp.svg',
                'image' => null,
                'is_featured' => false,
                'is_active' => true,
                'is_system' => true,
                'inspection_form' => 'by_vehicle',
                'button_text' => 'Book This Service',
                'sort_order' => 5,
                'features' => [
                    'Damp meter testing',
                    'Pressure check',
                    'Leak detection',
                ],
            ],
            [
                'name' => 'Repairs',
                'slug' => 'repairs',
                'subtitle' => 'Fixed properly, first time',
                'short_description' => 'Structural repairs, appliance fixes, replacement parts, and emergency mobile technician callouts.',
                'description' => 'Professional on-site fault resolution, OEM parts replacement, and appliance repair for motorhomes and caravans.',
                'price_from' => 0.00,
                'price_is_tbc' => true,
                'duration_minutes' => 120,
                'icon' => '/assets/services/repairs.svg',
                'image' => null,
                'is_featured' => false,
                'is_active' => true,
                'is_system' => true,
                'inspection_form' => 'none',
                'button_text' => 'Book This Service',
                'sort_order' => 6,
                'features' => [
                    'Structural repairs',
                    'Appliance fixes',
                    'Genuine parts',
                ],
            ],
        ];

        // 1. First upsert the 6 fixed services
        $validSlugs = array_column($services, 'slug');

        foreach ($services as $svcData) {
            Service::firstOrCreate(
                ['slug' => $svcData['slug']],
                $svcData
            );
        }

        // 2. Re-point any remaining booking items pointing to old legacy habitation-checks
        $oldHab = Service::where('slug', 'habitation-checks')->first();
        if ($oldHab) {
            $motorhomeSvc = Service::where('slug', 'motorhome-habitation-check')->first();
            $caravanSvc = Service::where('slug', 'caravan-servicing')->first();

            $items = BookingItem::where('service_id', $oldHab->id)->get();
            foreach ($items as $item) {
                $vehType = $item->booking?->vehicle?->vehicle_type;
                $targetId = ($vehType === 'caravan' && $caravanSvc) ? $caravanSvc->id : $motorhomeSvc?->id;
                if ($targetId) {
                    $item->update(['service_id' => $targetId]);
                }
            }

            $oldHab->delete();
        }

        // 3. Remove any services not among the 6 valid services
        Service::whereNotIn('slug', $validSlugs)->delete();

        // 4. Flush cache
        if (class_exists(\App\Services\CacheService::class)) {
            app(\App\Services\CacheService::class)->flushServices();
        }
    }
}
