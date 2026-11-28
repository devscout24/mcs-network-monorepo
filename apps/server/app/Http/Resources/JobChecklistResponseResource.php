<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;

/**
 * @mixin \App\Models\JobChecklistResponse
 */
class JobChecklistResponseResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => (int) $this->id,
            'section' => $this->section,
            'item_name' => $this->item_name,
            'status' => $this->status, // 'pass', 'fail', 'advisory', 'na'
            'notes' => $this->notes,
            'updated_at' => $this->updated_at ? Carbon::parse($this->updated_at)->toIso8601String() : null,
        ];
    }
}
