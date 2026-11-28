<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Data migration: adds rows only if missing, so values already edited in
 * the admin dashboard are never overwritten.
 */
return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        // New company settings (edit in Admin > Settings > General)
        $settings = [
            'company_registration_number' => '',
            'company_registered_address' => '',
            'company_registered_country' => 'Scotland',
            'company_tagline' => 'Motorhome and caravan servicing across the UK. Certified engineers, booked and paid online.',
            'email_logo_url' => '',
        ];
        foreach ($settings as $key => $value) {
            if (!DB::table('site_settings')->where('key', $key)->exists()) {
                DB::table('site_settings')->insert([
                    'key' => $key, 'value' => $value, 'group' => 'general',
                    'created_at' => $now, 'updated_at' => $now,
                ]);
            }
        }
        Cache::forget('site_settings_all_dict');

        // Twin Axle Caravan service: duplicate of Caravan Servicing (only if services are already seeded;
        // on fresh DBs / tests, ServiceSeeder creates all services in canonical order)
        $base = DB::table('services')->where('slug', 'caravan-servicing')->first();
        if ($base && !DB::table('services')->where('slug', 'twin-axle-caravan-servicing')->exists()) {
            $row = (array) $base;
            unset($row['id']);
            $row = array_merge($row, [
                'name' => 'Twin Axle Caravan Servicing',
                'slug' => 'twin-axle-caravan-servicing',
                'subtitle' => 'Twin axle tourer annual service & damp inspection',
                'is_featured' => $base->is_featured ?? true,
                'is_active' => true,
                'is_system' => true,
                'sort_order' => ($base->sort_order ?? 2),
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            DB::table('services')->insert($row);
            Cache::flush();
        }
    }

    public function down(): void
    {
        DB::table('services')->where('slug', 'twin-axle-caravan-servicing')->delete();
    }
};
