<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Models\Engineer;
use Illuminate\Http\Request;

class AdminEngineerWebController extends Controller
{
    /**
     * List certified engineers with status filter and search.
     */
    public function engineers(Request $request)
    {
        $status = $request->get('status', 'all');
        $search = $request->get('search');

        $query = Engineer::with(['user', 'jobs'])->latest();

        if ($status === 'active') {
            $query->whereHas('user', fn($q) => $q->where('is_active', true));
        } elseif ($status === 'suspended') {
            $query->whereHas('user', fn($q) => $q->where('is_active', false));
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('postcode', 'like', "%{$search}%")
                  ->orWhereHas('user', function ($uq) use ($search) {
                      $uq->where('name', 'like', "%{$search}%")
                         ->orWhere('email', 'like', "%{$search}%");
                  });
            });
        }

        $engineers = $query->paginate(15)->withQueryString();

        return view('admin.engineers', compact('engineers', 'status', 'search'));
    }

    /**
     * Show comprehensive engineer dossier.
     */
    public function showEngineer(int $id)
    {
        $engineer = Engineer::with([
            'user',
            'schedules',
            'paymentMethods',
            'jobs.booking.vehicle',
            'earnings',
            'payoutRequests',
            'reviews',
        ])->findOrFail($id);

        return view('admin.engineer-detail', compact('engineer'));
    }

    /**
     * Update engineer account status (active vs suspended).
     */
    public function updateEngineerStatus(Request $request, int $id)
    {
        $validated = $request->validate([
            'status' => ['required', 'in:active,suspended'],
        ]);

        $engineer = Engineer::with('user')->findOrFail($id);
        $isActive = ($validated['status'] === 'active');
        $engineer->user->update(['is_active' => $isActive]);

        return back()->with('success', "Engineer status updated to {$validated['status']}.");
    }

    /**
     * Update engineer base postcode, service area, and travel radius (auto-geocoding via postcodes.io).
     */
    public function updateEngineerLocation(Request $request, int $id)
    {
        $validated = $request->validate([
            'postcode' => ['required', 'string', 'max:15'],
            'service_area' => ['required', 'string', 'max:255'],
            'service_radius_miles' => ['required', 'integer', 'min:5', 'max:250'],
        ]);

        $engineer = Engineer::findOrFail($id);
        $cleanPostcode = strtoupper(trim($validated['postcode']));
        $coords = app(\App\Services\AvailabilityService::class)->geocodePostcode($cleanPostcode);

        $engineer->update([
            'postcode' => $cleanPostcode,
            'service_area' => trim($validated['service_area']),
            'service_radius_miles' => (int) $validated['service_radius_miles'],
            'latitude' => $coords['lat'] ?? $engineer->latitude,
            'longitude' => $coords['lng'] ?? $engineer->longitude,
        ]);

        return back()->with('success', $coords
            ? "Location & radius updated for {$cleanPostcode} (coordinates matched)."
            : "Location & radius updated for {$cleanPostcode} (could not geocode postcode; previous coordinates kept)."
        );
    }
}
