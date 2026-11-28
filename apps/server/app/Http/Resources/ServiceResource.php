<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\Service
 */
class ServiceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $priceFrom = (float) $this->price_from;

        return [
            'id' => (int) $this->id,
            'name' => (string) $this->name,
            'title' => (string) $this->name,
            'slug' => (string) $this->slug,
            'subtitle' => $this->subtitle,
            'short_description' => $this->short_description,
            'description' => $this->description,
            'price_from' => $priceFrom,
            'price_is_tbc' => (bool) $this->price_is_tbc,
            'price' => $this->price_is_tbc ? 'Price TBC' : ('From £' . (fmod($priceFrom, 1) === 0.0 ? number_format($priceFrom, 0) : number_format($priceFrom, 2))),
            'priceLabel' => $this->price_is_tbc ? 'From £TBC' : ('From £' . (fmod($priceFrom, 1) === 0.0 ? number_format($priceFrom, 0) : number_format($priceFrom, 2))),
            'duration_minutes' => (int) $this->duration_minutes,
            'icon' => $this->icon,
            'iconSrc' => $this->icon ? "/assets/icons/{$this->icon}.svg" : null,
            'features' => $this->features ?? [],
            'is_active' => (bool) $this->is_active,
            'is_featured' => (bool) $this->is_featured,
            'button_text' => $this->button_text ?? 'Book Now',
            'buttonText' => $this->button_text ?? 'Book Now',
            'buttonHref' => "/booking?service={$this->slug}",
            'sort_order' => (int) $this->sort_order,
        ];
    }
}
