<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;

/**
 * @mixin \App\Models\Booking
 */
class BookingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => (int) $this->id,
            'reference' => (string) $this->reference,
            'customer_name' => (string) $this->customer_name,
            'customer_email' => (string) $this->customer_email,
            'customer_phone' => (string) $this->customer_phone,
            'customer_address' => $this->customer_address,
            'customer_city' => $this->customer_city,
            'customer_postcode' => $this->customer_postcode,
            'preferred_date' => $this->preferred_date ? Carbon::parse($this->preferred_date)->format('Y-m-d') : null,
            'preferred_time_slot' => $this->preferred_time_slot,
            'notes' => $this->notes,
            'total_amount' => (float) $this->total_amount,
            'deposit_amount' => (float) $this->deposit_amount,
            'payment_status' => $this->payment_status,
            'status' => $this->status,
            'items' => BookingItemResource::collection($this->whenLoaded('items')),
            'vehicle' => VehicleResource::make($this->whenLoaded('vehicle')),
            'assigned_engineer' => $this->when($this->relationLoaded('job') && $this->job && $this->job->relationLoaded('engineer') && $this->job->engineer, function () {
                return [
                    'id' => (int) $this->job->engineer->id,
                    'name' => $this->job->engineer->user?->name,
                    'phone' => $this->job->engineer->user?->phone,
                    'average_rating' => (float) ($this->job->engineer->average_rating ?? 0.0),
                ];
            }),
            'created_at' => $this->created_at ? Carbon::parse($this->created_at)->toIso8601String() : null,
        ];
    }
}
