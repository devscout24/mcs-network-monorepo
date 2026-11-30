<?php

namespace App\Services;

use App\Models\Engineer;
use App\Models\SiteSetting;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class AvailabilityService
{
    /**
     * Approximate coordinate mapping for major UK outward postcode areas.
     */
    protected array $ukPostcodeCoords = [
        'LS' => ['lat' => 53.7997, 'lng' => -1.5491], // Leeds
        'M'  => ['lat' => 53.4808, 'lng' => -2.2426], // Manchester
        'B'  => ['lat' => 52.4862, 'lng' => -1.8904], // Birmingham
        'HG' => ['lat' => 53.9921, 'lng' => -1.5372], // Harrogate
        'BD' => ['lat' => 53.7957, 'lng' => -1.7594], // Bradford
        'WF' => ['lat' => 53.6829, 'lng' => -1.4969], // Wakefield
        'S'  => ['lat' => 53.3811, 'lng' => -1.4701], // Sheffield
        'YO' => ['lat' => 53.9599, 'lng' => -1.0873], // York
        'NE' => ['lat' => 54.9783, 'lng' => -1.6178], // Newcastle
        'DH' => ['lat' => 54.7761, 'lng' => -1.5733], // Durham
        'DL' => ['lat' => 54.5240, 'lng' => -1.5540], // Darlington
        'HU' => ['lat' => 53.7457, 'lng' => -0.3367], // Hull
        'DN' => ['lat' => 53.5228, 'lng' => -1.1312], // Doncaster
        'HD' => ['lat' => 53.6458, 'lng' => -1.7850], // Huddersfield
        'HX' => ['lat' => 53.7258, 'lng' => -1.8637], // Halifax
        'EH' => ['lat' => 55.9533, 'lng' => -3.1883], // Edinburgh
        'G'  => ['lat' => 55.8642, 'lng' => -4.2518], // Glasgow
        'IV' => ['lat' => 57.4778, 'lng' => -4.2247], // Inverness / Highlands
        'KW' => ['lat' => 58.4410, 'lng' => -3.0948], // Wick / Highlands
        'HS' => ['lat' => 58.2094, 'lng' => -6.3849], // Outer Hebrides
        'ZE' => ['lat' => 60.1530, 'lng' => -1.1493], // Shetland
        'BT' => ['lat' => 54.5973, 'lng' => -5.9301], // Northern Ireland
        'IM' => ['lat' => 54.1533, 'lng' => -4.4817], // Isle of Man
        'GY' => ['lat' => 49.4578, 'lng' => -2.5422], // Guernsey
        'JE' => ['lat' => 49.2144, 'lng' => -2.1312], // Jersey
        'TR' => ['lat' => 50.2632, 'lng' => -5.0510], // Truro / Cornwall
        'PL' => ['lat' => 50.3755, 'lng' => -4.1427], // Plymouth
    ];

    /**
     * Resolve lat/lng from UK postcode via free postcodes.io API (with local outward-code fallback).
     */
    public function geocodePostcode(string $postcode): ?array
    {
        $clean = strtoupper(trim(str_replace(' ', '', $postcode)));
        if ($clean === '') {
            return null;
        }

        // 1. Try live postcodes.io API (free, no key/credits required) and cache for 30 days
        try {
            $cached = Cache::remember("postcode_geo_{$clean}", now()->addDays(30), function () use ($clean) {
                $response = Http::timeout(4)->get("https://api.postcodes.io/postcodes/" . urlencode($clean));
                if ($response->successful()) {
                    $result = $response->json('result');
                    if (is_array($result) && isset($result['latitude'], $result['longitude'])) {
                        return [
                            'lat' => (float) $result['latitude'],
                            'lng' => (float) $result['longitude'],
                        ];
                    }
                }
                return null;
            });

            if (is_array($cached) && isset($cached['lat'], $cached['lng'])) {
                return $cached;
            }
        } catch (\Throwable $e) {
            // Fall through to local prefix map if offline/timeout
        }

        // 2. Fallback to approximate outward postcode prefix map
        foreach ($this->ukPostcodeCoords as $prefix => $coords) {
            if (str_starts_with($clean, $prefix)) {
                return $coords;
            }
        }

        return null;
    }

    /**
     * Calculate distance between two coordinates in miles using Haversine formula.
     */
    public function calculateDistanceMiles(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadius = 3959; // Miles

        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);

        $a = sin($dLat / 2) * sin($dLat / 2) +
             cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
             sin($dLon / 2) * sin($dLon / 2);

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return round($earthRadius * $c, 1);
    }

    /**
     * Find certified engineers covering the given postcode.
     */
    public function findCoveringEngineers(string $postcode): array
    {
        $coords = $this->geocodePostcode($postcode);
        if (!$coords) {
            return [];
        }

        $engineers = Engineer::where('is_available', true)
            ->whereHas('user', function ($q) {
                $q->where('is_active', true);
            })
            ->with(['user', 'schedules', 'scheduleOverrides'])
            ->get();

        $matching = [];

        foreach ($engineers as $engineer) {
            if ($engineer->latitude && $engineer->longitude) {
                $distance = $this->calculateDistanceMiles(
                    $coords['lat'],
                    $coords['lng'],
                    (float) $engineer->latitude,
                    (float) $engineer->longitude
                );

                if ($distance <= $engineer->service_radius_miles) {
                    $matching[] = [
                        'engineer' => $engineer,
                        'distance_miles' => $distance,
                    ];
                }
            }
        }

        // Sort by closest proximity
        usort($matching, fn($a, $b) => $a['distance_miles'] <=> $b['distance_miles']);

        return $matching;
    }

    /**
     * Generate available dates and slots for the next 14 days based on covering engineers.
     */
    public function getAvailableSlots(string $postcode, ?string $engineerSlug = null): array
    {
        $coords = $this->geocodePostcode($postcode);
        if ($coords === null) {
            return [
                'covered' => false,
                'is_nationwide_dispatch' => false,
                'postcode' => strtoupper(trim($postcode)),
                'engineers_count' => 0,
                'message' => 'We could not recognise this postcode. Please check and try again, or contact our support team for help.',
                'slots' => [],
                'dates' => [],
                'time_slots' => [],
                'timeSlots' => [],
            ];
        }

        $covering = $this->findCoveringEngineers($postcode);

        // If booking via an engineer's direct QR link (/book/{slug}), scope calendar availability to that engineer's diary
        if (!empty($engineerSlug) && !empty($covering)) {
            $slugClean = strtolower(trim($engineerSlug));
            $matchedQr = array_values(array_filter(
                $covering,
                fn ($item) => strtolower((string) ($item['engineer']->slug ?? '')) === $slugClean
            ));
            if (!empty($matchedQr)) {
                $covering = $matchedQr;
            }
        }

        // Check for remote / off-mainland / Highlands postcodes with no active local coverage
        $remotePrefixes = ['KW', 'IV', 'HS', 'ZE', 'BT', 'IM', 'GY', 'JE'];
        $clean = strtoupper(trim(str_replace(' ', '', $postcode)));
        $isRemoteArea = false;
        foreach ($remotePrefixes as $prefix) {
            if (str_starts_with($clean, $prefix)) {
                $isRemoteArea = true;
                break;
            }
        }

        $allowNationwideFallback = filter_var(
            SiteSetting::get('allow_nationwide_fallback', true),
            FILTER_VALIDATE_BOOLEAN
        );

        if (($isRemoteArea || !$allowNationwideFallback) && empty($covering)) {
            return [
                'covered' => false,
                'is_nationwide_dispatch' => false,
                'postcode' => strtoupper(trim($postcode)),
                'engineers_count' => 0,
                'message' => 'We currently do not have a certified mobile engineer directly serving ' . strtoupper(trim($postcode)) . '. Please contact our support team at ' . \App\Support\Company::phone() . ' to discuss custom dispatch options.',
                'slots' => [],
                'dates' => [],
                'time_slots' => [],
                'timeSlots' => [],
            ];
        }

        // Respect admin-configured booking date rules with strict boundary restraints (min >= 0, max <= 365)
        $minDays = max(0, (int) SiteSetting::get('booking_min_days_notice', 2));
        $maxDays = min(365, max($minDays, (int) SiteSetting::get('booking_max_days_advance', 30)));

        if (empty($covering)) {
            // Provide nationwide dispatch availability so valid UK postcodes are covered
            $availableDays = [];
            $today = Carbon::today();

            for ($i = $minDays; $i <= $maxDays; $i++) {
                $date = $today->copy()->addDays($i);
                $dayOfWeek = $date->dayOfWeek; // 0 = Sunday, 1 = Monday, ...
                if ($dayOfWeek === 0) continue; // Skip Sundays

                $availableDays[] = [
                    'id' => $date->format('Y-m-d'),
                    'date' => $date->format('Y-m-d'),
                    'day_name' => $date->format('l'),
                    'formatted_date' => $date->format('D, j M Y'),
                    'dayOfWeek' => strtoupper($date->format('D')),
                    'dayNumber' => $date->format('j'),
                    'fullDateString' => $date->format('D j M'),
                    'time_slots' => $dayOfWeek === 6 ? ['Morning (08:00 - 12:00)'] : ['Morning (08:00 - 12:00)', 'Afternoon (12:00 - 16:00)'],
                ];
            }

            $bookingDates = [];
            foreach ($availableDays as $slot) {
                $carbonDate = Carbon::parse($slot['date']);
                $bookingDates[] = [
                    'id' => $slot['date'],
                    'dayOfWeek' => strtoupper($carbonDate->format('D')),
                    'dayNumber' => $carbonDate->format('j'),
                    'fullDateString' => $carbonDate->format('D j M'),
                ];
            }

            $standardTimeSlots = [
                ['id' => 'morning', 'title' => 'Morning', 'timeRange' => '8:00 AM – 12:00 PM'],
                ['id' => 'afternoon', 'title' => 'Afternoon', 'timeRange' => '12:00 PM – 4:00 PM'],
                ['id' => 'evening', 'title' => 'Evening', 'timeRange' => '4:00 PM – 7:00 PM'],
            ];

            return [
                'covered' => true,
                'is_nationwide_dispatch' => true,
                'postcode' => strtoupper(trim($postcode)),
                'engineers_count' => 1,
                'message' => 'Nationwide coverage confirmed. A certified MCS partner will be assigned to your area.',
                'min_days_notice' => $minDays,
                'max_days_advance' => $maxDays,
                'min_booking_date' => $today->copy()->addDays($minDays)->format('Y-m-d'),
                'max_booking_date' => $today->copy()->addDays($maxDays)->format('Y-m-d'),
                'slots' => $availableDays,
                'dates' => $bookingDates,
                'time_slots' => $standardTimeSlots,
                'timeSlots' => $standardTimeSlots,
            ];
        }

        $availableDays = [];
        $today = Carbon::today();

        // Check availability between minDays and maxDays
        for ($i = $minDays; $i <= $maxDays; $i++) {
            $date = $today->copy()->addDays($i);
            $dayOfWeek = $date->dayOfWeek; // 0 = Sunday, 1 = Monday, ...

            $slotsForDay = [];
            $dateStr = $date->format('Y-m-d');
            foreach ($covering as $item) {
                $override = $item['engineer']->scheduleOverrides
                    ->first(fn ($o) => $o->date->format('Y-m-d') === $dateStr);

                if ($override) {
                    $isAvail = (bool) $override->is_available;
                } else {
                    $schedule = $item['engineer']->schedules->firstWhere('day_of_week', $dayOfWeek);
                    $isAvail = $schedule && $schedule->is_available;
                }

                if ($isAvail) {
                    $slotsForDay[] = 'Morning (08:00 - 12:00)';
                    if ($dayOfWeek !== 6) { // Saturdays morning only
                        $slotsForDay[] = 'Afternoon (12:00 - 16:00)';
                    }
                }
            }

            if (!empty($slotsForDay)) {
                $availableDays[] = [
                    'id' => $date->format('Y-m-d'),
                    'date' => $date->format('Y-m-d'),
                    'day_name' => $date->format('l'),
                    'formatted_date' => $date->format('D, j M Y'),
                    'dayOfWeek' => strtoupper($date->format('D')),
                    'dayNumber' => $date->format('j'),
                    'fullDateString' => $date->format('D j M'),
                    'time_slots' => array_values(array_unique($slotsForDay)),
                ];
            }
        }

        $bookingDates = [];
        foreach ($availableDays as $slot) {
            $carbonDate = Carbon::parse($slot['date']);
            $bookingDates[] = [
                'id' => $slot['date'],
                'dayOfWeek' => strtoupper($carbonDate->format('D')),
                'dayNumber' => $carbonDate->format('j'),
                'fullDateString' => $carbonDate->format('D j M'),
            ];
        }

        $standardTimeSlots = [
            ['id' => 'morning', 'title' => 'Morning', 'timeRange' => '8:00 AM – 12:00 PM'],
            ['id' => 'afternoon', 'title' => 'Afternoon', 'timeRange' => '12:00 PM – 4:00 PM'],
            ['id' => 'evening', 'title' => 'Evening', 'timeRange' => '4:00 PM – 7:00 PM'],
        ];

        return [
            'covered' => true,
            'postcode' => strtoupper(trim($postcode)),
            'engineers_count' => count($covering),
            'min_days_notice' => $minDays,
            'max_days_advance' => $maxDays,
            'min_booking_date' => $today->copy()->addDays($minDays)->format('Y-m-d'),
            'max_booking_date' => $today->copy()->addDays($maxDays)->format('Y-m-d'),
            'slots' => $availableDays,
            'dates' => $bookingDates,
            'time_slots' => $standardTimeSlots,
            'timeSlots' => $standardTimeSlots,
        ];
    }
}
