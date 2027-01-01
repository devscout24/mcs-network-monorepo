<?php

namespace App\Http\Requests;

use App\Models\Service;
use App\Models\SiteSetting;
use Illuminate\Foundation\Http\FormRequest;

class CreateBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $merge = [];

        // Service IDs: support selectedServiceIds or service_ids, and resolve slugs to IDs if needed
        $rawServiceIds = $this->input('selectedServiceIds', $this->input('service_ids'));
        if (is_array($rawServiceIds)) {
            $resolvedIds = [];
            foreach ($rawServiceIds as $idOrSlug) {
                if (is_numeric($idOrSlug)) {
                    $resolvedIds[] = (int) $idOrSlug;
                } else {
                    $svc = Service::where('slug', $idOrSlug)->first();
                    if (! $svc && $idOrSlug === 'habitation-checks') {
                        $vehType = strtolower((string) $this->input('vehicle.vehicle_type', $this->input('vehicle_type', 'motorhome')));
                        $targetSlug = $vehType === 'caravan' ? 'caravan-servicing' : 'motorhome-habitation-check';
                        $svc = Service::where('slug', $targetSlug)->first();
                    }
                    if ($svc) {
                        $resolvedIds[] = $svc->id;
                    }
                }
            }
            if (! empty($resolvedIds)) {
                $merge['service_ids'] = $resolvedIds;
            }
        }

        // Customer
        if ($this->has('customer') && is_array($this->input('customer'))) {
            $customer = $this->input('customer');
            $merge['customer_name'] = $customer['fullName'] ?? $customer['name'] ?? $this->input('customer_name');
            $merge['customer_email'] = $customer['email'] ?? $this->input('customer_email');
            $merge['customer_phone'] = $customer['phone'] ?? $this->input('customer_phone');
        }

        // Location
        if ($this->has('location') && is_array($this->input('location'))) {
            $loc = $this->input('location');
            $merge['customer_address'] = $loc['addressLine1'] ?? $loc['address'] ?? $this->input('customer_address');
            $merge['customer_city'] = $loc['townCity'] ?? $loc['city'] ?? $this->input('customer_city');
            $merge['customer_postcode'] = $loc['postcode'] ?? $this->input('customer_postcode');
        }

        // Vehicle
        if ($this->has('vehicle') && is_array($this->input('vehicle'))) {
            $veh = $this->input('vehicle');
            $merge['registration_number'] = $veh['registration'] ?? $veh['registration_number'] ?? $this->input('registration_number');
            $makeModel = $veh['makeModel'] ?? $veh['make_model'] ?? null;
            if ($makeModel && ! $this->has('make')) {
                $parts = explode(' ', trim($makeModel), 2);
                $merge['make'] = $parts[0];
                $merge['model'] = $parts[1] ?? '';
            }
            $merge['vehicle_type'] = $veh['vehicle_type'] ?? $this->input('vehicle_type', 'motorhome');
        }

        // Date & Slot
        if (! $this->has('preferred_date')) {
            $rawDate = $this->input('selectedDate', $this->input('date', $this->input('selectedDateId')));
            if ($rawDate) {
                if (is_array($rawDate)) {
                    $rawDate = $this->resolveSelectedDate($rawDate);
                }
                if ($rawDate) {
                    $timestamp = strtotime((string) $rawDate);
                    if ($timestamp !== false) {
                        $merge['preferred_date'] = date('Y-m-d', $timestamp);
                    } elseif (preg_match('/^date-\d+$/i', (string) $rawDate)) {
                        // Mock date identifier fallback from frontend fixtures (e.g. date-1 -> today + 3 days)
                        $offset = max(2, (int) str_replace(['date-', 'DATE-'], '', (string) $rawDate) + 1);
                        $merge['preferred_date'] = now()->addDays($offset)->format('Y-m-d');
                    }
                }
            }
        }
        if (! $this->has('preferred_time_slot')) {
            $rawSlot = $this->input('selectedTimeSlot', $this->input('timeSlot', $this->input('selectedTimeSlotId')));
            if (is_array($rawSlot)) {
                $rawSlot = $rawSlot['title'] ?? $rawSlot['timeRange'] ?? $rawSlot['id'] ?? null;
            }
            if ($rawSlot) {
                $slotMap = [
                    'morning' => 'Morning (08:00 - 12:00)',
                    'afternoon' => 'Afternoon (12:00 - 16:00)',
                    'evening' => 'Evening (16:00 - 19:00)',
                ];
                $merge['preferred_time_slot'] = $slotMap[strtolower((string) $rawSlot)] ?? (string) $rawSlot;
            }
        }

        // Assigned engineer from booking flow (e.g. /book/tom-mitchell)
        if (! $this->has('engineer_slug')) {
            if ($this->has('assignedEngineer.slug')) {
                $merge['engineer_slug'] = $this->input('assignedEngineer.slug');
            } elseif ($this->has('assignedEngineer') && is_array($this->input('assignedEngineer'))) {
                $merge['engineer_slug'] = $this->input('assignedEngineer.slug') ?? $this->input('assignedEngineer.id');
            }
        }

        // Default vehicle type if omitted
        if (! $this->has('vehicle_type') && empty($merge['vehicle_type'])) {
            $merge['vehicle_type'] = 'motorhome';
        }

        // QR flyer flag
        if ($this->has('isQrBooking') && ! $this->has('is_flyer_booking')) {
            $merge['is_flyer_booking'] = $this->boolean('isQrBooking');
        }

        if (! empty($merge)) {
            $this->merge($merge);
        }
    }

    /**
     * Pick the exact calendar date from a frontend date option.
     * Display text such as "Wed 6 Jan" has no year, so PHP would assume the current one and turn a
     * January appointment booked in December into a past date. It is only used when it includes a year.
     *
     * @param  array<string, mixed>  $dateOption
     */
    private function resolveSelectedDate(array $dateOption): ?string
    {
        foreach (['id', 'date'] as $key) {
            $value = $dateOption[$key] ?? null;
            if (is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}/', $value)) {
                return $value;
            }
        }

        $displayText = $dateOption['fullDateString'] ?? null;
        if (is_string($displayText) && preg_match('/\b\d{4}\b/', $displayText)) {
            return $displayText;
        }

        $fallback = $this->input('selectedDateId') ?? $dateOption['id'] ?? null;

        return is_string($fallback) ? $fallback : null;
    }

    public function rules(): array
    {
        $minDays = max(0, (int) SiteSetting::get('booking_min_days_notice', 2));
        $maxDays = min(365, max($minDays, (int) SiteSetting::get('booking_max_days_advance', 30)));

        $minDateStr = $minDays === 0 ? 'today' : now()->addDays($minDays)->format('Y-m-d');
        $maxDateStr = now()->addDays($maxDays)->format('Y-m-d');

        return [
            // Step 1: Services
            'service_ids' => ['required', 'array', 'min:1'],
            'service_ids.*' => ['integer', 'exists:services,id'],

            // Step 2: Customer Contact & Location
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_email' => ['required', 'email', 'max:255'],
            'customer_phone' => ['required', 'string', 'max:30'],
            'customer_address' => ['required', 'string', 'max:255'],
            'customer_city' => ['nullable', 'string', 'max:100'],
            'customer_postcode' => ['required', 'string', 'min:3', 'max:15'],

            // Step 3: Date & Slot
            'preferred_date' => [
                'required',
                'date',
                'after_or_equal:'.$minDateStr,
                'before_or_equal:'.$maxDateStr,
            ],
            'preferred_time_slot' => ['required', 'string', 'max:50'],

            // Step 4: Vehicle details
            'vehicle_type' => ['nullable', 'string', 'in:motorhome,caravan,campervan'],
            'make' => ['nullable', 'string', 'max:100'],
            'model' => ['nullable', 'string', 'max:100'],
            'year' => ['nullable', 'string', 'max:10'],
            'registration_number' => ['nullable', 'string', 'max:20'],
            'current_location_type' => ['nullable', 'string', 'in:home,storage_facility,campsite,other'],
            'site_location_notes' => ['nullable', 'string', 'max:1000'],
            'notes' => ['nullable', 'string', 'max:2000'],

            // Referral / QR Flyer Tracking
            'engineer_slug' => ['nullable', 'string', 'max:100'],
            'referral_code' => ['nullable', 'string', 'max:100'],
            'is_flyer_booking' => ['nullable', 'boolean'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $serviceIds = $this->input('service_ids', []);
            if (! empty($serviceIds) && is_array($serviceIds)) {
                $services = Service::whereIn('id', $serviceIds)->pluck('slug')->toArray();
                $vehType = strtolower((string) $this->input('vehicle_type', ''));

                if (array_intersect(['caravan-servicing', 'twin-axle-caravan-servicing'], $services) && $vehType !== 'caravan') {
                    $validator->errors()->add(
                        'vehicle_type',
                        'Caravan Servicing can only be booked for caravans. Please select a caravan or change your service selection.'
                    );
                }

                if (in_array('motorhome-habitation-check', $services) && $vehType === 'caravan') {
                    $validator->errors()->add(
                        'vehicle_type',
                        'Motorhome Habitation Check cannot be booked for a caravan. Please select Caravan Servicing instead.'
                    );
                }
            }
        });
    }

    public function messages(): array
    {
        return [
            'preferred_date.after_or_equal' => 'The preferred appointment date cannot be in the past or earlier than the required minimum notice period.',
            'preferred_date.before_or_equal' => 'The preferred appointment date cannot be scheduled more than 1 year in advance.',
        ];
    }
}
