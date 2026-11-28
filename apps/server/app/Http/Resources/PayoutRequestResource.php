<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;

/**
 * @mixin \App\Models\PayoutRequest
 */
class PayoutRequestResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => (int) $this->id,
            'reference_number' => (string) $this->reference_number,
            'amount' => (float) $this->amount,
            'status' => $this->status, // 'pending', 'approved', 'rejected', 'processed'
            'payment_method' => PaymentMethodResource::make($this->whenLoaded('paymentMethod')),
            'admin_notes' => $this->admin_notes,
            'processed_at' => $this->processed_at ? Carbon::parse($this->processed_at)->toIso8601String() : null,
            'created_at' => $this->created_at ? Carbon::parse($this->created_at)->toIso8601String() : null,
        ];
    }
}
