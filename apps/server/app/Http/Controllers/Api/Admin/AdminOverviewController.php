<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Earning;
use App\Models\Engineer;
use App\Models\Job;
use App\Models\PayoutRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminOverviewController extends Controller
{
    /**
     * Get platform-wide analytics and KPIs for Super Admin Dashboard.
     */
    public function index(Request $request): JsonResponse
    {
        $capturedRevenue = (float) \App\Models\Payment::where('status', 'captured')->sum('captured_amount');
        $totalRevenue = $capturedRevenue > 0 ? $capturedRevenue : (float) Earning::sum('gross_amount');
        $platformCommission = (float) Earning::sum('platform_fee');

        $totalBookings = Booking::count();
        $activeBookings = Booking::whereIn('status', ['pending', 'assigned', 'confirmed', 'in_progress'])->count();
        $completedBookings = Booking::where('status', 'completed')->count();

        $activeEngineers = Engineer::whereHas('user', function ($q) {
            $q->where('is_active', true);
        })->count();

        $pendingPayoutsCount = PayoutRequest::where('status', 'pending')->count();
        $pendingPayoutsAmount = (float) PayoutRequest::where('status', 'pending')->sum('amount');

        // Recent 5 bookings
        $recentBookings = Booking::with(['items.service', 'job.engineer.user'])
            ->orderByDesc('created_at')
            ->limit(5)
            ->get();

        return $this->successResponse([
            'kpis' => [
                'total_gross_revenue' => $totalRevenue,
                'platform_commission' => $platformCommission,
                'total_bookings' => $totalBookings,
                'active_bookings' => $activeBookings,
                'completed_bookings' => $completedBookings,
                'active_engineers' => $activeEngineers,
                'pending_payouts_count' => $pendingPayoutsCount,
                'pending_payouts_amount' => $pendingPayoutsAmount,
            ],
            'recent_bookings' => $recentBookings,
        ], 'Admin platform overview retrieved.');
    }
}
