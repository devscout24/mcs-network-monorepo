<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Engineer;
use App\Models\EngineerApplication;
use App\Models\Job;
use App\Models\Payment;
use App\Models\PayoutRequest;

class AdminOverviewWebController extends Controller
{
    /**
     * Show Executive Overview KPI Dashboard.
     */
    public function overview()
    {
        $capturedRevenue = (float) Payment::where('status', 'captured')->sum('captured_amount');
        $totalRev = $capturedRevenue > 0
            ? $capturedRevenue
            : (float) Booking::where('payment_status', 'captured')->sum('total_amount');

        $kpis = [
            'total_revenue' => $totalRev,
            'total_bookings' => Booking::count(),
            'active_engineers' => Engineer::whereHas('user', fn($q) => $q->where('is_active', true))->count(),
            'pending_applications' => EngineerApplication::where('status', 'pending')->count(),
            'pending_payouts_count' => PayoutRequest::where('status', 'pending')->count(),
            'pending_payouts_amount' => PayoutRequest::where('status', 'pending')->sum('amount'),
            'completed_jobs' => Job::where('status', 'completed')->count(),
            'unassigned_bookings' => Booking::whereIn('status', ['pending', 'confirmed'])
                ->where(function ($q) {
                    $q->doesntHave('job')->orWhereHas('job', fn($jq) => $jq->whereNull('engineer_id'));
                })->count(),
        ];

        $recent_bookings = Booking::with(['vehicle', 'job.engineer.user', 'items.service'])
            ->latest()
            ->take(8)
            ->get();

        return view('admin.overview', compact('kpis', 'recent_bookings'));
    }
}
