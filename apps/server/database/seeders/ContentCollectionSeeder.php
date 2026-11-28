<?php

namespace Database\Seeders;

use App\Models\ContentCollection;
use App\Models\ContentCollectionItem;
use App\Models\Page;
use App\Models\PageSection;
use Illuminate\Database\Seeder;

class ContentCollectionSeeder extends Seeder
{
    /**
     * Run database seeds for reusable repeater collections.
     */
    public function run(): void
    {
        // NOTE: All repeated/shared sections (Why Choose, Engineer Training CTA,
        // Trust Badges, FAQs, Platform Stats, and Engineer Perks) are managed
        // directly and synchronized across pages in PageContentSeeder.php.
        // The Repeater Library is reserved for future custom standalone collections.
    }

    /**
     * Resolve full asset URL using backend domain.
     */
    private function assetUrl(string $path): string
    {
        $baseUrl = rtrim(config('app.url', 'http://localhost:8000'), '/');
        return $baseUrl . '/' . ltrim($path, '/');
    }
}
