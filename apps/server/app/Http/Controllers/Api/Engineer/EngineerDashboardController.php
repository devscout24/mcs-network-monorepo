<?php

namespace App\Http\Controllers\Api\Engineer;

use App\Http\Controllers\Controller;
use App\Http\Resources\JobDetailResource;
use App\Models\Earning;
use App\Models\Job;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EngineerDashboardController extends Controller
{
    /**
     * Return summary KPI statistics and today's schedule for engineer dashboard.
     */
    public function index(Request $request): JsonResponse
    {
        $engineer = $request->user()->engineer;

        if (!$engineer) {
            return $this->errorResponse('Engineer profile not found for user.', 404);
        }

        $engineer->syncPerformanceMetrics();
        $engineer->refresh();

        // 1. KPI counts
        $newJobsCount = Job::where('engineer_id', $engineer->id)
            ->where('status', 'new')
            ->count();

        $activeJobsCount = Job::where('engineer_id', $engineer->id)
            ->whereIn('status', ['accepted', 'in_progress', 'quote_sent', 'quote_declined', 'quote_paid', 'repair_booked', 'awaiting_mcs_signoff'])
            ->count();

        $completedMonthCount = Job::where('engineer_id', $engineer->id)
            ->where('status', 'completed')
            ->whereMonth('completed_at', now()->month)
            ->whereYear('completed_at', now()->year)
            ->count();

        // 2. Financials
        $availableBalance = Earning::where('engineer_id', $engineer->id)
            ->where('status', 'available')
            ->sum('net_amount');

        $pendingBalance = Earning::where('engineer_id', $engineer->id)
            ->where('status', 'pending')
            ->sum('net_amount');

        // 3. Next upcoming job (including repair booked appointments)
        $upcomingJob = Job::where('engineer_id', $engineer->id)
            ->whereIn('status', ['new', 'accepted', 'in_progress', 'repair_booked'])
            ->where(function ($q) {
                $q->whereHas('repairAppointment', function ($sub) {
                    $sub->where('scheduled_date', '>=', now()->toDateString());
                })->orWhereHas('booking', function ($sub) {
                    $sub->where('preferred_date', '>=', now()->toDateString());
                });
            })
            ->with(['booking.items.service', 'booking.vehicle', 'earning', 'review', 'repairAppointment'])
            ->first();

        // 4. Action Needed: repair quote paid, awaiting engineer appointment booking (Figma S2)
        $actionNeededRepairJob = Job::where('engineer_id', $engineer->id)
            ->whereHas('latestRepairQuote', function ($q) {
                $q->where('status', 'paid');
            })
            ->whereDoesntHave('repairAppointment')
            ->with(['booking.items.service', 'booking.vehicle', 'latestRepairQuote.items'])
            ->first();

        return $this->successResponse([
            'engineer' => [
                'id' => $engineer->id,
                'name' => $request->user()->name,
                'is_available' => $engineer->is_available,
                'average_rating' => (float) $engineer->average_rating,
                'jobs_completed' => (int) $engineer->jobs_completed,
                'acceptance_rate' => (float) $engineer->acceptance_rate,
            ],
            'kpis' => [
                'new_jobs' => $newJobsCount,
                'active_jobs' => $activeJobsCount,
                'completed_this_month' => $completedMonthCount,
                'available_earnings' => (float) $availableBalance,
                'pending_earnings' => (float) $pendingBalance,
            ],
            'upcoming_job' => $upcomingJob ? new JobDetailResource($upcomingJob) : null,
            'action_needed_repair_job' => $actionNeededRepairJob ? new JobDetailResource($actionNeededRepairJob) : null,
        ], 'Dashboard statistics retrieved.');
    }
}
