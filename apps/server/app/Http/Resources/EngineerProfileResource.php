<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;

/**
 * @mixin \App\Models\Engineer
 */
class EngineerProfileResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $user = $this->user;

        return [
            'id' => (int) $this->id,
            'name' => $user?->name,
            'slug' => $this->slug,
            'bio' => $this->bio,
            'email' => $user?->email,
            'phone' => $user?->phone,
            'avatar' => $user?->avatar,
            'service_area' => $this->service_area,
            'service_radius_miles' => (int) $this->service_radius_miles,
            'postcode' => $this->postcode,
            'qualifications' => $this->qualifications ?? [],
            'insurance_expiry' => $this->insurance_expiry ? Carbon::parse($this->insurance_expiry)->format('Y-m-d') : null,
            'is_available' => (bool) $this->is_available,
            'acceptance_rate' => (float) $this->acceptance_rate,
            'on_time_rate' => (float) $this->on_time_rate,
            'average_rating' => (float) $this->average_rating,
            'jobs_completed' => (int) $this->jobs_completed,
        ];
    }
}
