<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Data migration: aligns existing seeded CMS copy with Scotland launch messaging
 * and canonical footer service slug links, without overwriting custom edits or
 * failing on unseeded databases.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('pages') || !Schema::hasTable('page_sections')) {
            return;
        }

        $now = now();

        // 1. Homepage (slug: home)
        $homePage = DB::table('pages')->where('slug', 'home')->first();
        if ($homePage) {
            if (is_string($homePage->meta_title) && stripos($homePage->meta_title, 'Nationwide') !== false) {
                DB::table('pages')->where('id', $homePage->id)->update([
                    'meta_title' => 'MCS Network — Mobile Motorhome & Caravan Servicing',
                    'meta_description' => 'Book certified mobile motorhome and caravan engineers online — launching across Scotland, coming soon UK-wide. Includes full service video and digital habitation check report.',
                    'updated_at' => $now,
                ]);
            }

            $hero = DB::table('page_sections')
                ->where('page_id', $homePage->id)
                ->where('section_key', 'hero')
                ->first();

            if ($hero) {
                $combined = ($hero->title ?? '') . ' ' . ($hero->subtitle ?? '') . ' ' . ($hero->description ?? '');
                if (stripos($combined, 'Nationwide') !== false) {
                    DB::table('page_sections')->where('id', $hero->id)->update([
                        'title' => 'MOBILE MOTORHOME & CARAVAN SERVICING',
                        'highlight_text' => 'MOTORHOME & CARAVAN SERVICING',
                        'subtitle' => 'Launching across Scotland, coming soon UK-wide.',
                        'description' => 'Book online with certified mobile engineers — you get a video of your whole service and a full digital habitation check report, carried out at your location.',
                        'updated_at' => $now,
                    ]);
                }
            }

            $features = DB::table('page_sections')
                ->where('page_id', $homePage->id)
                ->where('section_key', 'features_strip')
                ->first();

            if ($features && !empty($features->items)) {
                $items = json_decode((string) $features->items, true);
                if (is_array($items)) {
                    $changed = false;
                    foreach ($items as $idx => $item) {
                        if (!is_array($item)) {
                            continue;
                        }
                        $id = $item['id'] ?? '';
                        $title = $item['title'] ?? '';
                        if ($id === 'nationwide-coverage' || strtoupper((string) $title) === 'NATIONWIDE COVERAGE') {
                            $items[$idx] = [
                                'id' => 'scotland-coverage',
                                'title' => 'LAUNCHING IN SCOTLAND',
                                'description' => 'Mobile engineers across Scotland, expanding UK-wide soon.',
                                'iconSrc' => $item['iconSrc'] ?? '/assets/nationwide-coverage.svg',
                                'iconAlt' => 'Scotland Coverage Map Check Icon',
                            ];
                            $changed = true;
                        } elseif ($id === 'quality-assured') {
                            $items[$idx] = [
                                'id' => 'video-of-service',
                                'title' => 'VIDEO OF YOUR SERVICE',
                                'description' => 'You get a video of your whole service plus a digital habitation report.',
                                'iconSrc' => $item['iconSrc'] ?? '/assets/quality-assured.svg',
                                'iconAlt' => 'Video Walk-Through & Digital Report Icon',
                            ];
                            $changed = true;
                        }
                    }

                    if ($changed) {
                        DB::table('page_sections')->where('id', $features->id)->update([
                            'items' => json_encode(array_values($items)),
                            'updated_at' => $now,
                        ]);
                    }
                }
            }
        }

        // 2. Global Footer (slug: global, section_key: footer)
        $globalPage = DB::table('pages')->where('slug', 'global')->first();
        if ($globalPage) {
            $footer = DB::table('page_sections')
                ->where('page_id', $globalPage->id)
                ->where('section_key', 'footer')
                ->first();

            if ($footer) {
                $updates = [];
                $metadata = json_decode((string) ($footer->metadata ?? '[]'), true);
                if (!is_array($metadata)) {
                    $metadata = [];
                }

                $scotlandDesc = 'Certified mobile motorhome and caravan servicing with full video walk-throughs and digital reports — launching across Scotland, coming soon UK-wide.';
                $descText = (string) ($footer->description ?? '');
                $shortDesc = (string) ($metadata['short_description'] ?? '');

                if (stripos($descText, 'Nationwide') !== false || stripos($descText, 'across the UK') !== false) {
                    $updates['description'] = $scotlandDesc;
                }
                if (stripos($shortDesc, 'Nationwide') !== false || stripos($shortDesc, 'across the UK') !== false) {
                    $metadata['short_description'] = $scotlandDesc;
                }

                $coverage = (string) ($metadata['coverage'] ?? '');
                if ($coverage === '' || stripos($coverage, 'Nationwide') !== false) {
                    $metadata['coverage'] = 'Launching across Scotland, coming soon UK-wide';
                }

                $updates['metadata'] = json_encode($metadata);

                $items = json_decode((string) ($footer->items ?? '[]'), true);
                if (is_array($items)) {
                    $urls = array_map(fn ($i) => is_array($i) ? (string) ($i['url'] ?? ($i['href'] ?? '')) : '', $items);
                    $hasLegacyHash = false;
                    foreach ($urls as $u) {
                        if (in_array($u, ['/services#habitation', '/services#gas', '/services#electrical', '/services#damp'], true)) {
                            $hasLegacyHash = true;
                            break;
                        }
                    }
                    $missingCaravan = !in_array('/services#caravan-servicing', $urls, true)
                        || !in_array('/services#twin-axle-caravan-servicing', $urls, true);

                    if ($hasLegacyHash || $missingCaravan) {
                        $updates['items'] = json_encode([
                            ['label' => 'Motorhome Habitation Check', 'url' => '/services#motorhome-habitation-check'],
                            ['label' => 'Caravan Servicing', 'url' => '/services#caravan-servicing'],
                            ['label' => 'Twin Axle Caravan Servicing', 'url' => '/services#twin-axle-caravan-servicing'],
                            ['label' => 'Gas Safety Checks', 'url' => '/services#gas-safety-checks'],
                            ['label' => 'Electrical Checks', 'url' => '/services#electrical-checks'],
                            ['label' => 'Water & Damp Checks', 'url' => '/services#water-damp-checks'],
                            ['label' => 'Repairs', 'url' => '/services#repairs'],
                        ]);
                    }
                }

                $updates['updated_at'] = $now;
                DB::table('page_sections')->where('id', $footer->id)->update($updates);
            }
        }

        // 3. Contact page (slug: contact, section_key: contact_details)
        $contactPage = DB::table('pages')->where('slug', 'contact')->first();
        if ($contactPage) {
            $contactDetails = DB::table('page_sections')
                ->where('page_id', $contactPage->id)
                ->where('section_key', 'contact_details')
                ->first();

            if ($contactDetails && !empty($contactDetails->items)) {
                $items = json_decode((string) $contactDetails->items, true);
                if (is_array($items)) {
                    $changed = false;
                    foreach ($items as $idx => $item) {
                        if (is_array($item) && ($item['id'] ?? '') === 'coverage' && stripos((string) ($item['value'] ?? ''), 'Nationwide') !== false) {
                            $items[$idx]['value'] = 'Launching across Scotland, coming soon UK-wide';
                            $changed = true;
                        }
                    }
                    if ($changed) {
                        DB::table('page_sections')->where('id', $contactDetails->id)->update([
                            'items' => json_encode(array_values($items)),
                            'updated_at' => $now,
                        ]);
                    }
                }
            }
        }

        // 4. Services page hero & About page stats
        $servicesPage = DB::table('pages')->where('slug', 'services')->first();
        if ($servicesPage) {
            $servicesHero = DB::table('page_sections')
                ->where('page_id', $servicesPage->id)
                ->where('section_key', 'hero')
                ->first();
            if ($servicesHero && stripos((string) ($servicesHero->description ?? ''), 'nationwide') !== false) {
                DB::table('page_sections')->where('id', $servicesHero->id)->update([
                    'description' => 'Certified mobile engineers, transparent pricing — launching across Scotland, coming soon UK-wide.',
                    'updated_at' => $now,
                ]);
            }
        }

        $aboutPage = DB::table('pages')->where('slug', 'about')->first();
        if ($aboutPage) {
            $aboutStats = DB::table('page_sections')
                ->where('page_id', $aboutPage->id)
                ->where('section_key', 'stats')
                ->first();
            if ($aboutStats && !empty($aboutStats->items)) {
                $items = json_decode((string) $aboutStats->items, true);
                if (is_array($items)) {
                    $changed = false;
                    foreach ($items as $idx => $item) {
                        if (is_array($item) && ($item['id'] ?? '') === 'network' && ($item['value'] ?? '') === 'UK-Wide') {
                            $items[$idx]['value'] = 'Scotland';
                            $items[$idx]['label'] = 'Launching Now (UK Soon)';
                            $changed = true;
                        }
                    }
                    if ($changed) {
                        DB::table('page_sections')->where('id', $aboutStats->id)->update([
                            'items' => json_encode(array_values($items)),
                            'updated_at' => $now,
                        ]);
                    }
                }
            }
        }

        Cache::flush();
    }

    public function down(): void
    {
        // Safe non-destructive content migration
    }
};
