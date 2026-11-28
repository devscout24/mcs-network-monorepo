<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\Vehicle
 */
class VehicleResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => (int) $this->id,
            'vehicle_type' => $this->vehicle_type,
            'make' => $this->make,
            'model' => $this->model,
            'year' => $this->year !== null ? (int) $this->year : null,
            'registration_number' => $this->registration_number,
            'current_location_type' => $this->current_location_type,
            'site_location_notes' => $this->site_location_notes,
        ];
    }
}
