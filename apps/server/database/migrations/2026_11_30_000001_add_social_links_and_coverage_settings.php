<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();
        $defaults = [
            ['key' => 'social_facebook_url', 'value' => 'https://www.facebook.com/mcsnetworkuk', 'group' => 'general'],
            ['key' => 'social_instagram_url', 'value' => 'https://www.instagram.com/mcsnetworkuk?cnvx=Y3h5OGl3M3dkYXo3&utm_source=qr', 'group' => 'general'],
            ['key' => 'allow_nationwide_fallback', 'value' => 'true', 'group' => 'booking'],
        ];

        foreach ($defaults as $row) {
            if (!DB::table('site_settings')->where('key', $row['key'])->exists()) {
                DB::table('site_settings')->insert(array_merge($row, [
                    'created_at' => $now,
                    'updated_at' => $now,
                ]));
            }
        }

        Cache::forget('site_settings_all_dict');
    }

    public function down(): void
    {
        DB::table('site_settings')
            ->whereIn('key', ['social_facebook_url', 'social_instagram_url', 'allow_nationwide_fallback'])
            ->delete();
        Cache::forget('site_settings_all_dict');
    }
};
