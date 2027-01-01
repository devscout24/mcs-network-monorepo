<?php

namespace App\Services;

use App\Models\Engineer;
use App\Models\Job;
use App\Models\SiteSetting;
use App\Support\Company;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class AvailabilityService
{
    /**
     * Canonical arrival time-slot definitions mapped against engineer working hours (minutes from midnight).
     */
    public const SLOT_DEFINITIONS = [
        'morning' => [
            'id' => 'morning',
            'title' => 'Morning',
            'timeRange' => '8:00 AM – 12:00 PM',
            'label' => 'Morning (08:00 - 12:00)',
            'start' => 8 * 60,
            'end' => 12 * 60,
        ],
        'afternoon' => [
            'id' => 'afternoon',
            'title' => 'Afternoon',
            'timeRange' => '12:00 PM – 4:00 PM',
            'label' => 'Afternoon (12:00 - 16:00)',
            'start' => 12 * 60,
            'end' => 16 * 60,
        ],
        'evening' => [
            'id' => 'evening',
            'title' => 'Evening',
            'timeRange' => '4:00 PM – 7:00 PM',
            'label' => 'Evening (16:00 - 19:00)',
            'start' => 16 * 60,
            'end' => 19 * 60,
        ],
    ];

    /**
     * Approximate coordinate mapping for major UK outward postcode areas.
     */
    protected array $ukPostcodeCoords = [
        'LS' => ['lat' => 53.7997, 'lng' => -1.5491], // Leeds
        'M' => ['lat' => 53.4808, 'lng' => -2.2426], // Manchester
        'B' => ['lat' => 52.4862, 'lng' => -1.8904], // Birmingham
        'HG' => ['lat' => 53.9921, 'lng' => -1.5372], // Harrogate
        'BD' => ['lat' => 53.7957, 'lng' => -1.7594], // Bradford
        'WF' => ['lat' => 53.6829, 'lng' => -1.4969], // Wakefield
        'S' => ['lat' => 53.3811, 'lng' => -1.4701], // Sheffield
        'YO' => ['lat' => 53.9599, 'lng' => -1.0873], // York
        'NE' => ['lat' => 54.9783, 'lng' => -1.6178], // Newcastle
        'DH' => ['lat' => 54.7761, 'lng' => -1.5733], // Durham
        'DL' => ['lat' => 54.5240, 'lng' => -1.5540], // Darlington
        'HU' => ['lat' => 53.7457, 'lng' => -0.3367], // Hull
        'DN' => ['lat' => 53.5228, 'lng' => -1.1312], // Doncaster
        'HD' => ['lat' => 53.6458, 'lng' => -1.7850], // Huddersfield
        'HX' => ['lat' => 53.7258, 'lng' => -1.8637], // Halifax
        'EH' => ['lat' => 55.9533, 'lng' => -3.1883], // Edinburgh
        'G' => ['lat' => 55.8642, 'lng' => -4.2518], // Glasgow
        'ML' => ['lat' => 55.7770, 'lng' => -3.9912], // Motherwell
        'PA' => ['lat' => 55.8456, 'lng' => -4.4239], // Paisley
        'KA' => ['lat' => 55.6111, 'lng' => -4.4958], // Kilmarnock
        'FK' => ['lat' => 56.0019, 'lng' => -3.7839], // Falkirk
        'KY' => ['lat' => 56.1107, 'lng' => -3.1674], // Kirkcaldy / Fife
        'DD' => ['lat' => 56.4620, 'lng' => -2.9707], // Dundee
        'AB' => ['lat' => 57.1497, 'lng' => -2.0943], // Aberdeen
        'PH' => ['lat' => 56.3950, 'lng' => -3.4308], // Perth
        'DG' => ['lat' => 55.0709, 'lng' => -3.6051], // Dumfries
        'TD' => ['lat' => 55.6177, 'lng' => -2.8058], // Galashiels / Borders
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
                $response = Http::timeout(4)->get('https://api.postcodes.io/postcodes/'.urlencode($clean));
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

        // 2. Fallback to approximate outward postcode area map (exact area-letter match to avoid G matching GU)
        $area = preg_match('/^([A-Z]{1,2})/', $clean, $m) ? $m[1] : '';
        if ($area !== '' && isset($this->ukPostcodeCoords[$area])) {
            return $this->ukPostcodeCoords[$area];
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
     * Check whether a single engineer covers the given UK postcode.
     * Priority:
     *   1. If engineer has an explicit covered_postcodes list, match strictly against that list.
     *   2. Otherwise fall back to base postcode coordinates + service_radius_miles.
     *
     * @return array{covered: bool, distance_miles: float}
     */
    public function engineerCoversPostcode(Engineer $engineer, string $postcode, ?array $coords = null): array
    {
        $distance = 0.0;
        if ($coords && $engineer->latitude && $engineer->longitude) {
            $distance = $this->calculateDistanceMiles(
                $coords['lat'],
                $coords['lng'],
                (float) $engineer->latitude,
                (float) $engineer->longitude
            );
        }

        if ($engineer->hasExplicitPostcodeList()) {
            return [
                'covered' => $engineer->coversPostcodeExplicitly($postcode),
                'distance_miles' => $distance,
            ];
        }

        if ($coords && $engineer->latitude && $engineer->longitude) {
            return [
                'covered' => $distance <= (float) $engineer->service_radius_miles,
                'distance_miles' => $distance,
            ];
        }

        return [
            'covered' => false,
            'distance_miles' => 9999.0,
        ];
    }

    /**
     * Find certified engineers covering the given postcode.
     */
    public function findCoveringEngineers(string $postcode): array
    {
        $coords = $this->geocodePostcode($postcode);

        $engineers = Engineer::where('is_available', true)
            ->whereHas('user', function ($q) {
                $q->where('is_active', true);
            })
            ->with(['user', 'schedules', 'scheduleOverrides'])
            ->get();

        $matching = [];

        foreach ($engineers as $engineer) {
            $check = $this->engineerCoversPostcode($engineer, $postcode, $coords);
            if ($check['covered']) {
                $matching[] = [
                    'engineer' => $engineer,
                    'distance_miles' => $check['distance_miles'],
                ];
            }
        }

        // Sort by closest proximity
        usort($matching, fn ($a, $b) => $a['distance_miles'] <=> $b['distance_miles']);

        return $matching;
    }

    /**
     * Normalize any booking or repair time slot string into 'morning' | 'afternoon' | 'evening' | null.
     */
    public function normalizeSlotId(?string $raw): ?string
    {
        if (empty($raw)) {
            return null;
        }

        $lower = strtolower(trim($raw));
        if (str_contains($lower, 'morning')) {
            return 'morning';
        }
        if (str_contains($lower, 'afternoon')) {
            return 'afternoon';
        }
        if (str_contains($lower, 'evening')) {
            return 'evening';
        }

        if (preg_match('/(\d{1,2}):(\d{2})/', $lower, $m)) {
            $hour = (int) $m[1];
            if (str_contains($lower, 'pm') && $hour < 12) {
                $hour += 12;
            }
            if ($hour < 12) {
                return 'morning';
            }
            if ($hour < 16) {
                return 'afternoon';
            }

            return 'evening';
        }

        return null;
    }

    /**
     * Parse an HH:MM(:SS) time string into minutes from midnight.
     */
    protected function parseTimeToMinutes(?string $time, int $defaultMinutes): int
    {
        if (empty($time)) {
            return $defaultMinutes;
        }
        if (preg_match('/^(\d{1,2}):(\d{2})/', trim($time), $m)) {
            return ((int) $m[1] * 60) + (int) $m[2];
        }

        return $defaultMinutes;
    }

    /**
     * Batch-load already-booked slot IDs for one or more engineers across a date range.
     * Excludes declined/cancelled jobs and cancelled bookings so freed slots reopen automatically.
     *
     * @param  list<int>  $engineerIds
     * @return array<int, array<string, list<string>>>
     */
    public function getBookedSlotsByEngineer(array $engineerIds, Carbon $startDate, Carbon $endDate): array
    {
        if (empty($engineerIds)) {
            return [];
        }

        $startStr = $startDate->toDateString();
        $endStr = $endDate->toDateString();

        $jobs = Job::whereIn('engineer_id', $engineerIds)
            ->whereNotIn('status', ['cancelled', 'declined'])
            ->where(function ($query) use ($startStr, $endStr) {
                $query->whereHas('booking', function ($q) use ($startStr, $endStr) {
                    $q->whereNotIn('status', ['cancelled'])
                        ->whereBetween('preferred_date', [$startStr, $endStr]);
                })->orWhereHas('repairAppointment', function ($q) use ($startStr, $endStr) {
                    $q->whereNotIn('status', ['cancelled'])
                        ->whereBetween('scheduled_date', [$startStr, $endStr]);
                });
            })
            ->with(['booking', 'repairAppointment'])
            ->get();

        $booked = [];

        foreach ($jobs as $job) {
            $engId = (int) $job->engineer_id;

            if ($job->booking && ! in_array($job->booking->status, ['cancelled'], true) && $job->booking->preferred_date) {
                $dateKey = Carbon::parse($job->booking->preferred_date)->format('Y-m-d');
                $slotId = $this->normalizeSlotId($job->booking->preferred_time_slot) ?? 'morning';
                $booked[$engId][$dateKey][] = $slotId;
            }

            if ($job->repairAppointment && ! in_array($job->repairAppointment->status, ['cancelled'], true) && $job->repairAppointment->scheduled_date) {
                $dateKey = Carbon::parse($job->repairAppointment->scheduled_date)->format('Y-m-d');
                $slotId = $this->normalizeSlotId($job->repairAppointment->time_slot) ?? 'morning';
                $booked[$engId][$dateKey][] = $slotId;
            }
        }

        foreach ($booked as $engId => $dates) {
            foreach ($dates as $dateKey => $slots) {
                $booked[$engId][$dateKey] = array_values(array_unique($slots));
            }
        }

        return $booked;
    }

    /**
     * Compute the exact free slot IDs ('morning' | 'afternoon' | 'evening') for one engineer on a single date,
     * respecting date overrides, weekly working hours, and subtracting already-booked slots.
     *
     * @param  list<string>  $bookedSlotsForDay
     * @return list<string>
     */
    public function getEngineerAvailableSlotIdsForDate(
        Engineer $engineer,
        Carbon $date,
        array $bookedSlotsForDay = []
    ): array {
        $dateStr = $date->format('Y-m-d');
        $dayOfWeek = $date->dayOfWeek;

        $override = $engineer->scheduleOverrides
            ->first(fn ($o) => $o->date->format('Y-m-d') === $dateStr);

        if ($override) {
            if (! $override->is_available) {
                return [];
            }
            $startMin = $this->parseTimeToMinutes($override->start_time, 8 * 60);
            $endMin = $this->parseTimeToMinutes($override->end_time, 18 * 60);
        } else {
            $schedule = $engineer->schedules->firstWhere('day_of_week', $dayOfWeek);
            if (! $schedule || ! $schedule->is_available) {
                return [];
            }
            $startMin = $this->parseTimeToMinutes($schedule->start_time, 8 * 60);
            $endMin = $this->parseTimeToMinutes($schedule->end_time, 18 * 60);
        }

        if ($endMin <= $startMin) {
            return [];
        }

        $slotIds = [];
        $bestFallbackSlot = null;
        $bestOverlap = 0;

        foreach (self::SLOT_DEFINITIONS as $slotId => $def) {
            $overlap = min($endMin, $def['end']) - max($startMin, $def['start']);
            if ($overlap > $bestOverlap) {
                $bestOverlap = $overlap;
                $bestFallbackSlot = $slotId;
            }
            // Slot is offered if engineer's working hours cover at least 2.5 hours of the slot window
            // (e.g. 08:00-18:00 offers Morning + Afternoon; 08:00-19:00 adds Evening; 08:00-12:00 offers Morning only)
            if ($overlap >= 150) {
                $slotIds[] = $slotId;
            }
        }

        if (empty($slotIds) && $bestFallbackSlot !== null && $bestOverlap >= 60) {
            $slotIds[] = $bestFallbackSlot;
        }

        if (! empty($bookedSlotsForDay)) {
            $slotIds = array_values(array_diff($slotIds, $bookedSlotsForDay));
        }

        return $slotIds;
    }

    /**
     * Check whether a specific engineer is genuinely free on a given date (and optional time slot).
     */
    public function isEngineerAvailableOnDateSlot(
        Engineer $engineer,
        string $dateStr,
        ?string $rawSlot = null
    ): bool {
        if (! $engineer->is_available) {
            return false;
        }

        $engineer->loadMissing(['schedules', 'scheduleOverrides']);
        $date = Carbon::parse($dateStr)->startOfDay();
        $booked = $this->getBookedSlotsByEngineer([$engineer->id], $date, $date);
        $bookedForDay = $booked[$engineer->id][$date->format('Y-m-d')] ?? [];

        $freeSlotIds = $this->getEngineerAvailableSlotIdsForDate($engineer, $date, $bookedForDay);
        if (empty($freeSlotIds)) {
            return false;
        }

        $normalizedSlot = $this->normalizeSlotId($rawSlot);
        if ($normalizedSlot !== null) {
            return in_array($normalizedSlot, $freeSlotIds, true);
        }

        return true;
    }

    /**
     * Convert an ordered list of slot IDs into frontend BookingTimeSlotOption objects.
     *
     * @param  list<string>  $slotIds
     * @return list<array{id: string, title: string, timeRange: string}>
     */
    protected function formatSlotOptions(array $slotIds): array
    {
        $options = [];
        foreach (self::SLOT_DEFINITIONS as $id => $def) {
            if (in_array($id, $slotIds, true)) {
                $options[] = [
                    'id' => $def['id'],
                    'title' => $def['title'],
                    'timeRange' => $def['timeRange'],
                ];
            }
        }

        return $options;
    }

    /**
     * Build the bookable calendar (dates + free slots) for a set of engineers across the booking window.
     *
     * @param  list<array{engineer: Engineer, distance_miles: float}>  $covering
     * @return array{slots: list<array<string, mixed>>, dates: list<array<string, mixed>>, unavailable_dates: list<array<string, string>>, slot_ids: list<string>}
     */
    protected function buildDiaryCalendar(array $covering, Carbon $today, int $minDays, int $maxDays): array
    {
        $windowStart = $today->copy()->addDays($minDays);
        $windowEnd = $today->copy()->addDays($maxDays);

        // Batch-fetch already-booked jobs & repair appointments for all covering engineers
        $engineerIds = array_map(fn ($item) => (int) $item['engineer']->id, $covering);
        $bookedByEngineer = $this->getBookedSlotsByEngineer($engineerIds, $windowStart, $windowEnd);

        $availableDays = [];
        $bookingDates = [];
        $unavailableDates = [];
        $unionSlotIds = [];

        for ($i = $minDays; $i <= $maxDays; $i++) {
            $date = $today->copy()->addDays($i);
            $dateStr = $date->format('Y-m-d');

            $freeSlotIdsForDay = [];
            foreach ($covering as $item) {
                $eng = $item['engineer'];
                $bookedForDay = $bookedByEngineer[$eng->id][$dateStr] ?? [];
                $engSlots = $this->getEngineerAvailableSlotIdsForDate($eng, $date, $bookedForDay);
                $freeSlotIdsForDay = array_merge($freeSlotIdsForDay, $engSlots);
            }

            $freeSlotIdsForDay = array_values(array_unique($freeSlotIdsForDay));

            if (! empty($freeSlotIdsForDay)) {
                $daySlotOptions = $this->formatSlotOptions($freeSlotIdsForDay);
                $orderedIds = array_column($daySlotOptions, 'id');
                $daySlotLabels = array_map(fn ($id) => self::SLOT_DEFINITIONS[$id]['label'], $orderedIds);
                $unionSlotIds = array_merge($unionSlotIds, $orderedIds);

                $availableDays[] = [
                    'id' => $dateStr,
                    'date' => $dateStr,
                    'day_name' => $date->format('l'),
                    'formatted_date' => $date->format('D, j M Y'),
                    'dayOfWeek' => strtoupper($date->format('D')),
                    'dayNumber' => $date->format('j'),
                    'fullDateString' => $date->format('D j M Y'),
                    'time_slots' => $daySlotLabels,
                    'time_slot_options' => $daySlotOptions,
                ];

                $bookingDates[] = [
                    'id' => $dateStr,
                    'dayOfWeek' => strtoupper($date->format('D')),
                    'dayNumber' => $date->format('j'),
                    'fullDateString' => $date->format('D j M Y'),
                    'time_slots' => $daySlotOptions,
                    'timeSlots' => $daySlotOptions,
                ];
            } else {
                $unavailableDates[] = [
                    'id' => $dateStr,
                    'dayOfWeek' => strtoupper($date->format('D')),
                    'dayNumber' => $date->format('j'),
                    'fullDateString' => $date->format('D j M Y'),
                ];
            }
        }

        return [
            'slots' => $availableDays,
            'dates' => $bookingDates,
            'unavailable_dates' => $unavailableDates,
            'slot_ids' => array_values(array_unique($unionSlotIds)),
        ];
    }

    /**
     * Find the nearest engineer who covers the postcode and is genuinely free on that date & slot.
     * Ranked by lowest distance, then highest rating.
     */
    public function findNearestFreeEngineer(
        string $postcode,
        string $dateStr,
        ?string $rawSlot = null,
        ?int $excludeEngineerId = null
    ): ?Engineer {
        $free = array_filter(
            $this->findCoveringEngineers($postcode),
            fn (array $item) => $item['engineer']->id !== $excludeEngineerId
                && $this->isEngineerAvailableOnDateSlot($item['engineer'], $dateStr, $rawSlot)
        );

        usort($free, fn (array $a, array $b) => [$a['distance_miles'], $b['engineer']->average_rating]
            <=> [$b['distance_miles'], $a['engineer']->average_rating]);

        return $free[0]['engineer'] ?? null;
    }

    /**
     * Generate available dates and slots based on covering engineers (or a specific QR engineer's diary).
     */
    public function getAvailableSlots(string $postcode, ?string $engineerSlug = null): array
    {
        $cleanPostcode = strtoupper(trim($postcode));
        $coords = $this->geocodePostcode($postcode);
        $isQrScoped = ! empty($engineerSlug);
        $requestedEngineer = null;
        $isNearbyFallback = false;

        // 1. Direct QR code / engineer booking link: strictly scope to THAT engineer only
        if ($isQrScoped) {
            $slugClean = strtolower(trim($engineerSlug));
            $qrEngineer = Engineer::where(fn ($q) => $q
                ->whereRaw('LOWER(slug) = ?', [$slugClean])
                ->orWhere('id', is_numeric($slugClean) ? (int) $slugClean : 0))
                ->with(['user', 'schedules', 'scheduleOverrides'])
                ->first();

            if (! $qrEngineer) {
                return [
                    'covered' => false,
                    'is_nationwide_dispatch' => false,
                    'postcode' => $cleanPostcode,
                    'engineers_count' => 0,
                    'message' => 'This engineer is currently unavailable for direct bookings. Please contact our support team at '.Company::phone().'.',
                    'slots' => [],
                    'dates' => [],
                    'time_slots' => [],
                    'timeSlots' => [],
                ];
            }

            if ($coords === null && ! $qrEngineer->hasExplicitPostcodeList()) {
                return [
                    'covered' => false,
                    'is_nationwide_dispatch' => false,
                    'postcode' => $cleanPostcode,
                    'engineers_count' => 0,
                    'message' => 'We could not recognise this postcode. Please check and try again, or contact our support team for help.',
                    'slots' => [],
                    'dates' => [],
                    'time_slots' => [],
                    'timeSlots' => [],
                ];
            }

            $coverageCheck = $this->engineerCoversPostcode($qrEngineer, $postcode, $coords);
            if (! $coverageCheck['covered']) {
                $engName = $qrEngineer->user?->name ?? 'This engineer';

                return [
                    'covered' => false,
                    'is_nationwide_dispatch' => false,
                    'postcode' => $cleanPostcode,
                    'engineers_count' => 0,
                    'message' => "{$engName} does not cover {$cleanPostcode}. Please check your postcode or contact our support team at ".Company::phone().'.',
                    'slots' => [],
                    'dates' => [],
                    'time_slots' => [],
                    'timeSlots' => [],
                ];
            }

            $requestedEngineer = $qrEngineer;

            // An engineer who is switched off has no bookable diary, so nearby engineers are offered further down
            $covering = $qrEngineer->is_available && $qrEngineer->user?->is_active ? [[
                'engineer' => $qrEngineer,
                'distance_miles' => $coverageCheck['distance_miles'],
            ]] : [];
        } else {
            // 2. Standard website booking: match all covering engineers (explicit postcode list or radius)
            $covering = $this->findCoveringEngineers($postcode);

            if ($coords === null && empty($covering)) {
                return [
                    'covered' => false,
                    'is_nationwide_dispatch' => false,
                    'postcode' => $cleanPostcode,
                    'engineers_count' => 0,
                    'message' => 'We could not recognise this postcode. Please check and try again, or contact our support team for help.',
                    'slots' => [],
                    'dates' => [],
                    'time_slots' => [],
                    'timeSlots' => [],
                ];
            }
        }

        // Check for remote / off-mainland / Highlands postcodes with no active local coverage
        $remotePrefixes = ['KW', 'IV', 'HS', 'ZE', 'BT', 'IM', 'GY', 'JE'];
        $cleanNoSpace = strtoupper(trim(str_replace(' ', '', $postcode)));
        $area = preg_match('/^([A-Z]{1,2})/', $cleanNoSpace, $am) ? $am[1] : '';
        $isRemoteArea = in_array($area, $remotePrefixes, true);

        $allowNationwideFallback = filter_var(
            SiteSetting::get('allow_nationwide_fallback', true),
            FILTER_VALIDATE_BOOLEAN
        );

        if (! $isQrScoped && ($isRemoteArea || ! $allowNationwideFallback) && empty($covering)) {
            return [
                'covered' => false,
                'is_nationwide_dispatch' => false,
                'postcode' => $cleanPostcode,
                'engineers_count' => 0,
                'message' => 'We currently do not have a certified mobile engineer directly serving '.$cleanPostcode.'. Please contact our support team at '.Company::phone().' to discuss custom dispatch options.',
                'slots' => [],
                'dates' => [],
                'time_slots' => [],
                'timeSlots' => [],
            ];
        }

        // Respect admin-configured booking date rules with strict boundary restraints (min >= 0, max <= 365)
        $minDays = max(0, (int) SiteSetting::get('booking_min_days_notice', 2));
        $maxDays = min(365, max($minDays, (int) SiteSetting::get('booking_max_days_advance', 30)));
        $today = Carbon::today();
        $windowStart = $today->copy()->addDays($minDays);
        $windowEnd = $today->copy()->addDays($maxDays);

        if (! $isQrScoped && empty($covering)) {
            // Nationwide dispatch fallback (only when allow_nationwide_fallback = true and NOT a QR booking)
            $availableDays = [];
            $bookingDates = [];

            for ($i = $minDays; $i <= $maxDays; $i++) {
                $date = $today->copy()->addDays($i);
                $dayOfWeek = $date->dayOfWeek;
                if ($dayOfWeek === 0) {
                    continue;
                }

                $daySlotIds = $dayOfWeek === 6 ? ['morning'] : ['morning', 'afternoon'];
                $daySlotOptions = $this->formatSlotOptions($daySlotIds);
                $daySlotLabels = array_map(fn ($id) => self::SLOT_DEFINITIONS[$id]['label'], $daySlotIds);

                $availableDays[] = [
                    'id' => $date->format('Y-m-d'),
                    'date' => $date->format('Y-m-d'),
                    'day_name' => $date->format('l'),
                    'formatted_date' => $date->format('D, j M Y'),
                    'dayOfWeek' => strtoupper($date->format('D')),
                    'dayNumber' => $date->format('j'),
                    'fullDateString' => $date->format('D j M Y'),
                    'time_slots' => $daySlotLabels,
                    'time_slot_options' => $daySlotOptions,
                ];

                $bookingDates[] = [
                    'id' => $date->format('Y-m-d'),
                    'dayOfWeek' => strtoupper($date->format('D')),
                    'dayNumber' => $date->format('j'),
                    'fullDateString' => $date->format('D j M Y'),
                    'time_slots' => $daySlotOptions,
                    'timeSlots' => $daySlotOptions,
                ];
            }

            $fallbackSlots = $this->formatSlotOptions(['morning', 'afternoon']);

            return [
                'covered' => true,
                'is_nationwide_dispatch' => true,
                'postcode' => $cleanPostcode,
                'engineers_count' => 1,
                'message' => 'Nationwide coverage confirmed. A certified MCS partner will be assigned to your area.',
                'min_days_notice' => $minDays,
                'max_days_advance' => $maxDays,
                'min_booking_date' => $windowStart->format('Y-m-d'),
                'max_booking_date' => $windowEnd->format('Y-m-d'),
                'slots' => $availableDays,
                'dates' => $bookingDates,
                'time_slots' => $fallbackSlots,
                'timeSlots' => $fallbackSlots,
            ];
        }

        $calendar = $this->buildDiaryCalendar($covering, $today, $minDays, $maxDays);

        // The QR engineer has nothing free in the whole window: offer the diaries of nearby engineers instead
        if ($isQrScoped && empty($calendar['dates'])) {
            $nearby = array_values(array_filter(
                $this->findCoveringEngineers($postcode),
                fn (array $item) => $item['engineer']->id !== $requestedEngineer->id
            ));
            $nearbyCalendar = $this->buildDiaryCalendar($nearby, $today, $minDays, $maxDays);

            if (! empty($nearbyCalendar['dates'])) {
                $covering = $nearby;
                $calendar = $nearbyCalendar;
                $isNearbyFallback = true;
            }
        }

        $availableDays = $calendar['slots'];
        $bookingDates = $calendar['dates'];

        $topLevelSlots = $this->formatSlotOptions($calendar['slot_ids']);

        $message = empty($bookingDates)
            ? ($isQrScoped
                ? 'This engineer currently has no available diary slots in the upcoming booking window. Please contact our support team at '.Company::phone().'.'
                : 'No available engineer diary slots were found for '.$cleanPostcode.' in the upcoming booking window.')
            : ($isNearbyFallback
                ? ($requestedEngineer->user?->name ?? 'Your chosen engineer').' is not available in the upcoming booking window. These dates are with another certified MCS engineer near you.'
                : 'Coverage confirmed and available slots generated.');

        return [
            'covered' => true,
            'is_nationwide_dispatch' => false,
            'is_qr_scoped' => $isQrScoped,
            'is_nearby_fallback' => $isNearbyFallback,
            // Days the chosen engineer is off or fully booked, shown greyed out on their own booking link
            'unavailable_dates' => $isQrScoped && ! $isNearbyFallback ? $calendar['unavailable_dates'] : [],
            'postcode' => $cleanPostcode,
            'engineers_count' => count($covering),
            'message' => $message,
            'min_days_notice' => $minDays,
            'max_days_advance' => $maxDays,
            'min_booking_date' => $windowStart->format('Y-m-d'),
            'max_booking_date' => $windowEnd->format('Y-m-d'),
            'slots' => $availableDays,
            'dates' => $bookingDates,
            'time_slots' => $topLevelSlots,
            'timeSlots' => $topLevelSlots,
        ];
    }
}
