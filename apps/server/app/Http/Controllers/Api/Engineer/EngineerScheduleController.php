<?php

namespace App\Http\Controllers\Api\Engineer;

use App\Http\Controllers\Controller;
use App\Models\EngineerSchedule;
use App\Models\EngineerScheduleOverride;
use App\Models\Job;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class EngineerScheduleController extends Controller
{
    /**
     * Get engineer's working schedule and calendar days (up to 2 months / 63 days) with assigned bookings.
     */
    public function getSchedule(Request $request): JsonResponse
    {
        $engineer = $request->user()->engineer;

        $schedules = EngineerSchedule::where('engineer_id', $engineer->id)
            ->orderBy('day_of_week')
            ->get();

        $dayNames = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];

        $formatted = $schedules->map(function ($s) use ($dayNames) {
            return [
                'id' => $s->id,
                'day_of_week' => $s->day_of_week,
                'day_name' => $dayNames[$s->day_of_week] ?? '',
                'start_time' => substr($s->start_time, 0, 5),
                'end_time' => substr($s->end_time, 0, 5),
                'is_available' => (bool) $s->is_available,
            ];
        });

        // Working hours format matching frontend MOCK_WORKING_HOURS
        $workingHours = [];
        // Map Monday (1) through Sunday (0)
        $order = [1, 2, 3, 4, 5, 6, 0];
        foreach ($order as $dayIndex) {
            $sch = $schedules->firstWhere('day_of_week', $dayIndex);
            $workingHours[] = [
                'day' => $dayNames[$dayIndex],
                'start' => $sch ? substr($sch->start_time, 0, 5) : '08:00',
                'end' => $sch ? substr($sch->end_time, 0, 5) : '18:00',
                'isUnavailable' => $sch ? ! $sch->is_available : true, // No saved hours = not bookable, same as AvailabilityService
            ];
        }

        // Parse starting week and number of days (default 84 days = 12 weeks)
        $startDateParam = $request->query('start_date');
        $daysCount = (int) $request->query('days', 84);
        $daysCount = min(max($daysCount, 7), 120);

        if ($startDateParam) {
            try {
                $weekStart = Carbon::parse($startDateParam)->startOfWeek();
            } catch (\Exception $e) {
                $weekStart = now()->startOfWeek();
            }
        } else {
            $weekStart = now()->startOfWeek();
        }

        $endDate = $weekStart->copy()->addDays($daysCount - 1)->endOfDay();

        // 1 Batch query for all jobs assigned to engineer in the full date range (including repair appointments)
        $allJobs = Job::where('engineer_id', $engineer->id)
            ->whereIn('status', ['new', 'accepted', 'in_progress', 'completed', 'quote_paid', 'repair_booked', 'awaiting_mcs_signoff'])
            ->where(function ($query) use ($weekStart, $endDate) {
                $query->whereHas('repairAppointment', function ($q) use ($weekStart, $endDate) {
                    $q->whereBetween('scheduled_date', [$weekStart->toDateString(), $endDate->toDateString()]);
                })->orWhereHas('booking', function ($q) use ($weekStart, $endDate) {
                    $q->whereBetween('preferred_date', [$weekStart->toDateString(), $endDate->toDateString()]);
                });
            })
            ->with(['booking.items.service', 'booking.vehicle', 'repairAppointment'])
            ->get();

        // Group jobs by effective appointment date string (Y-m-d)
        $jobsByDate = $allJobs->groupBy(function (Job $j) {
            if ($j->repairAppointment?->scheduled_date) {
                return Carbon::parse($j->repairAppointment->scheduled_date)->format('Y-m-d');
            }

            return $j->booking?->preferred_date ? Carbon::parse($j->booking->preferred_date)->format('Y-m-d') : '';
        });

        $overridesByDate = EngineerScheduleOverride::where('engineer_id', $engineer->id)
            ->whereBetween('date', [$weekStart->toDateString(), $endDate->toDateString()])
            ->get()
            ->keyBy(fn (EngineerScheduleOverride $o) => $o->date->format('Y-m-d'));

        $days = [];
        for ($i = 0; $i < $daysCount; $i++) {
            $date = $weekStart->copy()->addDays($i);
            $dateKey = $date->format('Y-m-d');
            $dayOfWeekNum = $date->dayOfWeek;
            $sch = $schedules->firstWhere('day_of_week', $dayOfWeekNum);
            $override = $overridesByDate->get($dateKey);

            $isUnavailable = $override
                ? ! $override->is_available
                : ($sch ? ! $sch->is_available : true);
            $startTime = $override
                ? substr($override->start_time, 0, 5)
                : ($sch ? substr($sch->start_time, 0, 5) : '08:00');
            $endTime = $override
                ? substr($override->end_time, 0, 5)
                : ($sch ? substr($sch->end_time, 0, 5) : '18:00');

            $dayJobs = ($jobsByDate->get($dateKey) ?? collect())->map(function (Job $j) {
                $b = $j->booking;
                $isRepair = $j->isRepair();
                $timeSlot = $j->repairAppointment ? (
                    $j->repairAppointment->time_slot === 'afternoon' ? '12:00' : '08:00'
                ) : substr($b->preferred_time_slot ?? '09:00', 0, 5);

                $title = $isRepair
                    ? 'Repairs — '.($b?->vehicle ? "{$b->vehicle->make} {$b->vehicle->model}" : 'Vehicle')
                    : ($b?->items->first()?->service->name ?? 'Inspection Service');

                return [
                    'id' => (string) $j->id,
                    'reference' => $b?->reference,
                    'time' => $timeSlot,
                    'title' => $title,
                    'customer' => $b?->customer_name,
                    'vehicle' => $b?->vehicle ? "{$b->vehicle->make} {$b->vehicle->model}" : null,
                    'location' => $b?->customer_postcode,
                    'status' => $j->status,
                    'is_repair' => $isRepair,
                ];
            })->values()->all();

            $days[] = [
                'id' => 'day-'.$dateKey,
                'date' => $dateKey,
                'dayOfWeek' => $date->format('D'),
                'dayNumber' => (int) $date->format('j'),
                'isToday' => $date->isToday(),
                'isUnavailable' => $isUnavailable,
                'isOverride' => (bool) $override,
                'startTime' => $startTime,
                'endTime' => $endTime,
                'jobs' => $dayJobs,
            ];
        }

        return $this->successResponse([
            'is_available' => (bool) $engineer->is_available,
            'schedules' => $formatted,
            'working_hours' => $workingHours,
            'workingHours' => $workingHours,
            'start_date' => $weekStart->format('Y-m-d'),
            'end_date' => $endDate->format('Y-m-d'),
            'total_days' => count($days),
            'days' => $days,
        ], 'Schedule retrieved.');
    }

    /**
     * Update working hours for specific days.
     */
    public function updateSchedule(Request $request): JsonResponse
    {
        $dayMap = [
            'sunday' => 0, 'sun' => 0,
            'monday' => 1, 'mon' => 1,
            'tuesday' => 2, 'tue' => 2,
            'wednesday' => 3, 'wed' => 3,
            'thursday' => 4, 'thu' => 4,
            'friday' => 5, 'fri' => 5,
            'saturday' => 6, 'sat' => 6,
        ];

        // Normalise payload whether sent as schedules or workingHours
        $items = $request->input('schedules', $request->input('workingHours', []));

        $normalized = [];
        foreach ($items as $item) {
            $day = $item['day_of_week'] ?? null;
            if ($day === null && isset($item['day'])) {
                $cleanDay = strtolower(trim($item['day']));
                $day = $dayMap[$cleanDay] ?? null;
            }

            if ($day !== null) {
                $isAvail = isset($item['is_available'])
                    ? (bool) $item['is_available']
                    : (isset($item['isUnavailable']) ? ! $item['isUnavailable'] : true);

                $startTime = $item['start_time'] ?? $item['start'] ?? '08:00';
                if (! is_string($startTime) || ! preg_match('/^\d{1,2}:\d{2}(:\d{2})?$/', $startTime)) {
                    $startTime = '08:00';
                }
                $endTime = $item['end_time'] ?? $item['end'] ?? '18:00';
                if (! is_string($endTime) || ! preg_match('/^\d{1,2}:\d{2}(:\d{2})?$/', $endTime)) {
                    $endTime = '18:00';
                }

                $normalized[] = [
                    'day_of_week' => (int) $day,
                    'start_time' => $startTime,
                    'end_time' => $endTime,
                    'is_available' => $isAvail,
                ];
            }
        }

        $engineer = $request->user()->engineer;

        foreach ($normalized as $item) {
            EngineerSchedule::updateOrCreate(
                [
                    'engineer_id' => $engineer->id,
                    'day_of_week' => $item['day_of_week'],
                ],
                [
                    'start_time' => $item['start_time'],
                    'end_time' => $item['end_time'],
                    'is_available' => $item['is_available'],
                ]
            );
        }

        return $this->getSchedule($request);
    }

    /**
     * Toggle engineer overall availability (online/offline).
     */
    public function toggleAvailability(Request $request): JsonResponse
    {
        $engineer = $request->user()->engineer;

        $request->validate([
            'is_available' => ['required', 'boolean'],
        ]);

        $engineer->update([
            'is_available' => $request->is_available,
        ]);

        return $this->successResponse([
            'is_available' => (bool) $engineer->is_available,
        ], $engineer->is_available ? 'You are now marked as available for jobs.' : 'You are now marked as offline.');
    }

    /**
     * Set availability override for a specific calendar date (up to 12+ weeks ahead).
     */
    public function updateDateSchedule(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'date' => ['required', 'date', 'after_or_equal:today'],
            'is_available' => ['required', 'boolean'],
            'start_time' => ['nullable', 'regex:/^\d{1,2}:\d{2}(:\d{2})?$/'],
            'end_time' => ['nullable', 'regex:/^\d{1,2}:\d{2}(:\d{2})?$/'],
        ]);

        $engineer = $request->user()->engineer;
        $dateStr = Carbon::parse($validated['date'])->format('Y-m-d');

        EngineerScheduleOverride::updateOrCreate(
            [
                'engineer_id' => $engineer->id,
                'date' => $dateStr,
            ],
            [
                'is_available' => (bool) $validated['is_available'],
                'start_time' => substr($validated['start_time'] ?? '08:00', 0, 5),
                'end_time' => substr($validated['end_time'] ?? '18:00', 0, 5),
            ]
        );

        return $this->getSchedule($request);
    }

    /**
     * Remove a date-specific availability override, reverting that day to the weekly template.
     */
    public function deleteDateSchedule(Request $request, string $date): JsonResponse
    {
        $engineer = $request->user()->engineer;

        try {
            $dateStr = Carbon::parse($date)->format('Y-m-d');
        } catch (\Exception $e) {
            return $this->errorResponse('Invalid date format.', 422);
        }

        EngineerScheduleOverride::where('engineer_id', $engineer->id)
            ->whereDate('date', $dateStr)
            ->delete();

        return $this->getSchedule($request);
    }
}
