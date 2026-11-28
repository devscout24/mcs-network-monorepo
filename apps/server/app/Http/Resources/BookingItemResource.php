<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\BookingItem
 */
class BookingItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => (int) $this->id,
            'service_id' => (int) $this->service_id,
            'service_name' => $this->service?->name,
            'service_slug' => $this->service?->slug,
            'price_at_booking' => (float) $this->price_at_booking,
        ];
    }
}
