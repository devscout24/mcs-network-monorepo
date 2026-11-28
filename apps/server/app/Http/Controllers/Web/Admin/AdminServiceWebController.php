<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Models\Service;
use App\Services\CacheService;
use App\Services\FrontendRevalidationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AdminServiceWebController extends Controller
{
    /**
     * Show locked 6-service catalogue editor.
     */
    public function services()
    {
        // Auto-heal any existing services where price was entered but price_is_tbc was left stuck as true
        Service::where('price_from', '>', 0)
            ->where('price_is_tbc', true)
            ->update(['price_is_tbc' => false]);

        $services = Service::orderBy('sort_order')->get();
        return view('admin.services', compact('services'));
    }

    /**
     * Update service pricing, features, duration, and metadata.
     */
    public function updateService(Request $request, int $id)
    {
        $service = Service::findOrFail($id);

        $rules = [
            'subtitle' => ['nullable', 'string', 'max:255'],
            'short_description' => ['nullable', 'string', 'max:1000'],
            'description' => ['nullable', 'string'],
            'price_from' => ['required', 'numeric', 'min:0'],
            'price_is_tbc' => ['nullable', 'boolean'],
            'duration_minutes' => ['required', 'integer', 'min:15'],
            'features' => ['nullable', 'string'],
            'image' => ['nullable', 'string', 'max:500'],
            'image_file' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp,svg', 'max:5120'],
            'is_featured' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
            'button_text' => ['nullable', 'string', 'max:50'],
        ];

        if (!$service->is_system) {
            $rules['name'] = ['sometimes', 'required', 'string', 'max:255'];
            $rules['slug'] = ['nullable', 'string', 'max:255', "unique:services,slug,{$service->id}"];
        }

        $validated = $request->validate($rules);

        $slug = $service->slug;
        $name = $service->name;
        if (!$service->is_system) {
            $name = $validated['name'] ?? $service->name;
            $slug = !empty($validated['slug']) ? Str::slug($validated['slug']) : Str::slug($name);
        }

        $features = $service->features ?? [];
        if ($request->has('features')) {
            $features = array_values(array_filter(array_map('trim', explode("\n", $validated['features'] ?? ''))));
        }

        $priceIsTbc = $request->boolean('price_is_tbc') || ((float)$validated['price_from'] <= 0);

        $imageUrl = $service->image;
        if ($request->boolean('remove_image')) {
            $imageUrl = null;
        } elseif ($request->hasFile('image_file')) {
            $path = $request->file('image_file')->store('services', 'public');
            $imageUrl = Storage::url($path);
        } elseif ($request->has('image')) {
            $imageUrl = $validated['image'];
        }

        $service->update([
            'name' => $name,
            'slug' => $slug,
            'subtitle' => $validated['subtitle'] ?? null,
            'short_description' => $validated['short_description'] ?? null,
            'description' => $validated['description'] ?? null,
            'price_from' => $validated['price_from'],
            'price_is_tbc' => $priceIsTbc,
            'duration_minutes' => $validated['duration_minutes'],
            'features' => $features,
            'image' => $imageUrl,
            'is_featured' => $request->boolean('is_featured'),
            'is_active' => $request->boolean('is_active'),
            'button_text' => !empty($validated['button_text']) ? $validated['button_text'] : ($service->button_text ?: 'Book Now'),
        ]);

        app(CacheService::class)->flushServices();
        FrontendRevalidationService::revalidateServices();

        return back()->with('success', "Service '{$service->name}' updated successfully.");
    }
}
