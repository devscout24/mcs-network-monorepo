<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;

/**
 * @mixin \App\Models\Job
 */
class JobDetailResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $booking = $this->booking;

        return [
            'id' => (int) $this->id,
            'status' => $this->status,
            'booking_reference' => $booking?->reference,
            'preferred_date' => $booking?->preferred_date ? Carbon::parse($booking->preferred_date)->format('Y-m-d') : null,
            'preferred_time_slot' => $booking?->preferred_time_slot,
            'customer' => [
                'name' => $booking?->customer_name,
                'email' => $booking?->customer_email,
                'phone' => $booking?->customer_phone,
                'address' => $booking?->customer_address,
                'city' => $booking?->customer_city,
                'postcode' => $booking?->customer_postcode,
                'notes' => $booking?->notes,
            ],
            'vehicle' => VehicleResource::make($booking?->vehicle),
            'services' => BookingItemResource::collection($booking->items ?? []),
            'accepted_at' => $this->accepted_at ? Carbon::parse($this->accepted_at)->toIso8601String() : null,
            'started_at' => $this->started_at ? Carbon::parse($this->started_at)->toIso8601String() : null,
            'completed_at' => $this->completed_at ? Carbon::parse($this->completed_at)->toIso8601String() : null,
            'engineer_notes' => $this->engineer_notes,
            'decline_reason' => $this->decline_reason,
            'checklists' => JobChecklistResponseResource::collection($this->whenLoaded('checklistResponses')),
            'photos' => JobPhotoResource::collection($this->whenLoaded('photos')),
            'earning' => $this->when($this->relationLoaded('earning') && $this->earning, function () {
                return [
                    'gross_amount' => (float) $this->earning->gross_amount,
                    'net_amount' => (float) $this->earning->net_amount,
                    'status' => $this->earning->status,
                ];
            }),
            'review' => $this->when($this->relationLoaded('review') && $this->review, function () {
                return [
                    'id' => (int) $this->review->id,
                    'rating' => (int) ($this->review->overall_rating ?? 5),
                    'comment' => $this->review->comment,
                    'reviewer_name' => $this->booking?->customer_name,
                    'date' => $this->review->published_at ? Carbon::parse($this->review->published_at)->format('d M Y') : ($this->review->created_at ? Carbon::parse($this->review->created_at)->format('d M Y') : null),
                    'is_published' => (bool) $this->review->is_published,
                ];
            }),
            'created_at' => $this->created_at ? Carbon::parse($this->created_at)->toIso8601String() : null,
            'is_repair' => $this->isRepair(),
            'repair_phase' => $this->isRepair() ? (
                $this->repairProof?->signed_off_at ? 'signed_off' :
                ($this->repairProof ? 'awaiting_mcs_signoff' :
                ($this->repairAppointment ? 'repair_booked' :
                ($this->latestRepairQuote?->status === 'paid' ? 'quote_paid' :
                ($this->latestRepairQuote?->status === 'declined' ? 'quote_declined' :
                (($this->latestRepairQuote?->status === 'sent' || $this->latestRepairQuote?->status === 'viewed') ? 'quote_sent' : 'quote_draft')))))
            ) : null,
            'callout_charge_paid' => 75.00,
            'latest_repair_quote' => $this->latestRepairQuote ? [
                'id' => (int) $this->latestRepairQuote->id,
                'quote_reference' => $this->latestRepairQuote->quote_reference,
                'version' => (int) $this->latestRepairQuote->version,
                'status' => $this->latestRepairQuote->status,
                'customer_declined_reason' => $this->latestRepairQuote->customer_declined_reason,
                'subtotal' => (float) $this->latestRepairQuote->subtotal,
                'vat_amount' => (float) $this->latestRepairQuote->vat_amount,
                'total_amount' => (float) $this->latestRepairQuote->total_amount,
                'engineer_earnings' => (float) $this->latestRepairQuote->engineer_earnings,
                'valid_until' => $this->latestRepairQuote->valid_until ? $this->latestRepairQuote->valid_until->format('d M Y') : null,
                'items' => $this->latestRepairQuote->items->map(fn($it) => [
                    'id' => $it->id,
                    'type' => $it->type,
                    'description' => $it->description,
                    'cost_price' => $it->cost_price ? (float) $it->cost_price : null,
                    'sell_price' => (float) $it->sell_price,
                    'hours' => $it->hours ? (float) $it->hours : null,
                    'hourly_rate' => $it->hourly_rate ? (float) $it->hourly_rate : null,
                    'total_price' => (float) $it->total_price,
                ]),
            ] : null,
            'repair_appointment' => $this->repairAppointment ? [
                'id' => (int) $this->repairAppointment->id,
                'scheduled_date' => $this->repairAppointment->scheduled_date ? Carbon::parse($this->repairAppointment->scheduled_date)->format('Y-m-d') : null,
                'time_slot' => $this->repairAppointment->time_slot,
                'status' => $this->repairAppointment->status,
                'notes' => $this->repairAppointment->notes,
            ] : null,
            'repair_proof' => $this->repairProof ? [
                'id' => (int) $this->repairProof->id,
                'video_url' => $this->repairProof->video_url,
                'photos' => $this->repairProof->photos ?? [],
                'customer_confirmed' => (bool) $this->repairProof->customer_confirmed,
                'signed_off_at' => $this->repairProof->signed_off_at ? Carbon::parse($this->repairProof->signed_off_at)->toIso8601String() : null,
            ] : null,
        ];
    }
}
