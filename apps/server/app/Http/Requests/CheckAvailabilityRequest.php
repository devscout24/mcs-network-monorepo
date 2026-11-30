<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CheckAvailabilityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $merge = [];

        // Support { location: { postcode: 'LS1 2AB' } }
        if (!$this->has('postcode')) {
            $postcode = $this->input('location.postcode', $this->input('location.postCode', $this->input('post_code')));
            if ($postcode) {
                $merge['postcode'] = $postcode;
            }
        }

        // Support service_ids or selectedServiceIds or selectedServices with slugs
        $rawServiceIds = $this->input('selectedServiceIds', $this->input('service_ids', $this->input('services')));
        if (is_array($rawServiceIds)) {
            $resolvedIds = [];
            foreach ($rawServiceIds as $idOrSlug) {
                if (is_numeric($idOrSlug)) {
                    $resolvedIds[] = (int) $idOrSlug;
                } else {
                    $slug = is_string($idOrSlug) ? $idOrSlug : ($idOrSlug['id'] ?? $idOrSlug['slug'] ?? null);
                    if ($slug) {
                        $svc = \App\Models\Service::where('slug', $slug)->first();
                        if ($svc) {
                            $resolvedIds[] = $svc->id;
                        }
                    }
                }
            }
            if (!empty($resolvedIds)) {
                $merge['service_ids'] = $resolvedIds;
            }
        }

        if (!empty($merge)) {
            $this->merge($merge);
        }
    }

    public function rules(): array
    {
        return [
            'postcode' => ['required', 'string', 'min:2', 'max:15'],
            'engineer_slug' => ['nullable', 'string', 'max:100'],
            'service_ids' => ['nullable', 'array'],
            'service_ids.*' => ['integer', 'exists:services,id'],
        ];
    }
}
