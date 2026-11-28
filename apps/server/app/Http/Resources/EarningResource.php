<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;

/**
 * @mixin \App\Models\Earning
 */
class EarningResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => (int) $this->id,
            'job_id' => (int) $this->job_id,
            'booking_reference' => $this->job?->booking?->reference,
            'customer_name' => $this->job?->booking?->customer_name,
            'customer_phone' => $this->job?->booking?->customer_phone,
            'service_name' => $this->job?->booking?->items->first()?->service->name ?? 'Mobile Leisure Vehicle Service',
            'gross_amount' => (float) $this->gross_amount,
            'platform_fee' => (float) $this->platform_fee,
            'net_amount' => (float) $this->net_amount,
            'status' => $this->status, // 'pending', 'available', 'paid'
            'completed_date' => $this->job?->completed_at ? Carbon::parse($this->job->completed_at)->format('Y-m-d') : null,
            'paid_at' => $this->paid_at ? Carbon::parse($this->paid_at)->toIso8601String() : null,
            'created_at' => $this->created_at ? Carbon::parse($this->created_at)->toIso8601String() : null,
        ];
    }
}
