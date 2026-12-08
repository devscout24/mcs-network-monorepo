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
                  ->orWhere('covered_postcodes', 'like', "%{$search}%")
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
     * Update engineer base postcode, covered postcodes list, service area, and travel radius.
     */
    public function updateEngineerLocation(Request $request, int $id)
    {
        $validated = $request->validate([
            'postcode' => ['required', 'string', 'max:15'],
            'service_area' => ['required', 'string', 'max:255'],
            'service_radius_miles' => ['required', 'integer', 'min:5', 'max:250'],
            'covered_postcodes' => ['nullable', 'string', 'max:2000'],
        ]);

        $engineer = Engineer::findOrFail($id);
        $cleanPostcode = strtoupper(trim($validated['postcode']));
        $coords = app(\App\Services\AvailabilityService::class)->geocodePostcode($cleanPostcode);
        $parsedPostcodes = Engineer::parsePostcodeList($validated['covered_postcodes'] ?? '');

        $engineer->update([
            'postcode' => $cleanPostcode,
            'covered_postcodes' => !empty($parsedPostcodes) ? $parsedPostcodes : null,
            'service_area' => trim($validated['service_area']),
            'service_radius_miles' => (int) $validated['service_radius_miles'],
            'latitude' => $coords['lat'] ?? $engineer->latitude,
            'longitude' => $coords['lng'] ?? $engineer->longitude,
        ]);

        $postcodeSummary = !empty($parsedPostcodes)
            ? count($parsedPostcodes) . ' covered postcode(s) saved.'
            : 'Using base postcode + travel radius.';

        return back()->with('success', $coords
            ? "Coverage updated for {$cleanPostcode} (coordinates matched). {$postcodeSummary}"
            : "Coverage updated for {$cleanPostcode}. {$postcodeSummary}"
        );
    }
}
