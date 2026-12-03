@extends('admin.layouts.app')

@section('title', 'Services & Checklists')
@section('page_title', 'Services & Digital Checklists')
@section('page_subtitle', 'Catalog pricing, inspection question templates, and standardized engineering protocols')

@section('content')
<div class="space-y-6">

    <!-- Top Action Bar -->
    <div class="flex items-center justify-between">
        <div class="flex items-center gap-2">
            <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Locked Catalogue:</span>
            <span class="px-2.5 py-0.5 rounded-full bg-emerald-500/20 text-emerald-400 font-mono font-bold text-xs">{{ $services->count() }} Fixed Services</span>
        </div>

        <div class="flex items-center gap-2">
            <span class="px-3 py-1.5 rounded-xl bg-white/5 border border-white/10 text-xs font-mono text-slate-300">
                Official Catalogue: 6 Verified Platform Services
            </span>
        </div>
    </div>

    <!-- Main Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <!-- Services List -->
        <div class="space-y-4">
            <h2 class="text-xs font-bold uppercase tracking-wider text-slate-400">Active Catalog ({{ $services->count() }})</h2>

            <div class="space-y-4">
                @foreach($services as $index => $svc)
                    <div class="glass-panel p-5 rounded-2xl border border-white/5 hover:border-emerald-500/40 transition-all space-y-3">
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex items-start gap-3 min-w-0 pr-2">
                                @if($svc->image)
                                    <div class="w-12 h-12 rounded-xl overflow-hidden border border-white/10 flex-shrink-0 bg-obsidian-950">
                                        <img src="{{ $svc->image }}" alt="{{ $svc->name }}" class="w-full h-full object-cover">
                                    </div>
                                @endif
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2">
                                        <h3 class="text-sm font-bold text-white truncate">{{ $svc->name }}</h3>
                                    </div>
                                    @if($svc->subtitle)
                                        <p class="text-[11px] text-emerald-400 font-medium mt-0.5">{{ $svc->subtitle }}</p>
                                    @endif
                                    <p class="text-xs text-slate-400 mt-1 line-clamp-2">{{ $svc->short_description ?? $svc->description }}</p>
                                </div>
                            </div>
                            <div class="text-right flex-shrink-0">
                                <span class="font-mono text-sm font-bold text-emerald-400 block">
                                    {{ $svc->price_is_tbc ? 'Price TBC' : 'From £' . (fmod((float)$svc->price_from, 1) === 0.0 ? number_format($svc->price_from, 0) : number_format($svc->price_from, 2)) }}
                                </span>
                                <span class="text-[10px] text-slate-400 font-mono">{{ $svc->duration_minutes ?? 60 }} mins</span>
                            </div>
                        </div>

                        <!-- Service Metadata / Badges -->
                        <div class="flex items-center justify-between text-[11px] text-slate-400 pt-2 border-t border-white/5 font-mono">
                            <span class="flex items-center gap-1.5">
                                <span class="w-1.5 h-1.5 rounded-full {{ $svc->is_active ? 'bg-emerald-400' : 'bg-slate-500' }}"></span>
                                {{ $svc->is_active ? 'Active' : 'Inactive' }}
                            </span>
                            <span class="text-emerald-400 font-semibold font-mono">{{ $svc->inspection_form === 'by_vehicle' ? 'Vehicle Specific Protocol' : ($svc->inspection_form ? ucfirst(str_replace('-', ' ', $svc->inspection_form)) : 'Standard Protocol') }}</span>

                            <!-- Actions: Edit Only (Fixed System Service) -->
                            <div class="flex items-center gap-2">
                                <button type="button" onclick="openEditModal(__services[{{ $svc->id }}])" class="px-2.5 py-1 text-xs rounded-lg bg-emerald-500/10 text-emerald-400 hover:bg-emerald-500/20 font-semibold transition-colors flex items-center gap-1" title="Edit Service Copy & Price">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                                    <span>Edit</span>
                                </button>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Digital Inspection Protocols (INSPECTION_BUILD_SPEC §5) -->
        <div class="lg:col-span-2 space-y-6">
            <div class="glass-panel rounded-3xl p-6 space-y-4">
                <div class="flex items-center justify-between border-b border-white/5 pb-3">
                    <div>
                        <h2 class="text-base font-bold text-white">Digital Inspection Forms (Platform Seeded)</h2>
                        <p class="text-xs text-slate-400">Fixed 4-sheet digital inspection protocols selected automatically by vehicle type</p>
                    </div>
                    <span class="text-xs font-mono font-bold text-emerald-400 bg-emerald-500/10 px-2.5 py-1 rounded-xl">
                        2 Form Standards
                    </span>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <!-- Motorhome Protocol -->
                    <div class="p-4 rounded-2xl bg-white/[0.02] border border-white/5 space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold text-white">Motorhome Habitation Standard</span>
                            <span class="text-[10px] font-mono text-emerald-400 bg-emerald-500/10 px-2 py-0.5 rounded-full font-bold">43 Items</span>
                        </div>
                        <p class="text-xs text-slate-400">7 sections (Underbody, Electrical, Gas, Fire & Safety, Water, Bodywork, Ventilation). Includes mileage & registration tracking.</p>
                        <div class="text-[10px] text-slate-500 font-mono">
                            Governing: Standard Working Procedures
                        </div>
                    </div>

                    <!-- Caravan Protocol -->
                    <div class="p-4 rounded-2xl bg-white/[0.02] border border-white/5 space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold text-white">Touring Caravan Standard</span>
                            <span class="text-[10px] font-mono text-cyan-400 bg-cyan-500/10 px-2 py-0.5 rounded-full font-bold">57 Items</span>
                        </div>
                        <p class="text-xs text-slate-400">7 sections (Chassis & running gear, Electrical, Gas, Fire & Safety, Water, Bodywork, Ventilation). Includes wheel bolt torque & 5-position tyre table.</p>
                        <div class="text-[10px] text-slate-500 font-mono">
                            Governing: AWS Standard Working Procedures
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

</div>

<!-- Edit Service Modal -->
<div id="editServiceModal" class="hidden fixed inset-0 z-50 bg-black/80 backdrop-blur-sm flex items-center justify-center p-4 overflow-y-auto">
    <div class="glass-panel bg-obsidian-900 border border-white/10 rounded-3xl max-w-2xl w-full p-6 space-y-6 max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between border-b border-white/5 pb-4">
            <div>
                <h3 class="text-base font-bold text-white">Edit Service</h3>
                <p class="text-[11px] text-slate-400 mt-0.5">Edit pricing, duration, features, and marketing copy for this service.</p>
            </div>
            <button type="button" onclick="document.getElementById('editServiceModal').classList.add('hidden')" class="p-1.5 text-slate-400 hover:text-white rounded-lg cursor-pointer">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
            </button>
        </div>

        <form id="editServiceForm" method="POST" enctype="multipart/form-data" class="space-y-4">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">
                        Service Name <span class="text-[10px] text-amber-400 font-mono">(System Locked)</span>
                    </label>
                    <input type="text" id="edit_name" name="name" readonly class="w-full bg-obsidian-950/70 border border-white/5 rounded-xl px-3.5 py-2 text-xs text-slate-400 cursor-not-allowed">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">
                        Slug <span class="text-[10px] text-amber-400 font-mono">(System Locked)</span>
                    </label>
                    <input type="text" id="edit_slug" name="slug" readonly class="w-full bg-obsidian-950/70 border border-white/5 rounded-xl px-3.5 py-2 text-xs text-slate-400 cursor-not-allowed">
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-300 mb-1">Subtitle / Tagline</label>
                    <input type="text" id="edit_subtitle" name="subtitle" class="w-full bg-obsidian-850 border border-white/10 rounded-xl px-3.5 py-2 text-xs text-white">
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-300 mb-1">Button / CTA Text</label>
                    <input type="text" id="edit_button_text" name="button_text" maxlength="50" placeholder="Book Now" class="w-full bg-obsidian-850 border border-white/10 rounded-xl px-3.5 py-2 text-xs text-white">
                    <p class="text-[11px] text-slate-400 mt-1">Shown on the homepage and services page card buttons (max 50 characters).</p>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">Price From (£) *</label>
                    <input type="number" id="edit_price_from" name="price_from" step="0.01" min="0" required class="w-full bg-obsidian-850 border border-white/10 rounded-xl px-3.5 py-2 text-xs text-white font-mono">
                    <label class="flex items-center gap-2 cursor-pointer mt-2 select-none">
                        <input type="hidden" name="price_is_tbc" value="0">
                        <input type="checkbox" id="edit_price_is_tbc" name="price_is_tbc" value="1" class="rounded accent-emerald-500 w-4 h-4">
                        <span class="text-[11px] text-slate-300">Price is TBC (To Be Confirmed upon inspection)</span>
                    </label>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">Duration (Minutes) *</label>
                    <input type="number" id="edit_duration_minutes" name="duration_minutes" step="15" min="15" required class="w-full bg-obsidian-850 border border-white/10 rounded-xl px-3.5 py-2 text-xs text-white font-mono">
                </div>
            </div>

            <!-- Edit Service Image Upload -->
            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1">Service Card Image (Recommended: 800x600 photo or SVG)</label>
                <div class="flex items-center gap-3">
                    <div id="edit_image_preview_box" class="w-16 h-16 rounded-xl bg-obsidian-850 border border-white/10 flex items-center justify-center overflow-hidden flex-shrink-0 text-slate-500">
                        <img id="edit_image_preview_img" src="" class="w-full h-full object-cover hidden">
                        <span id="edit_image_preview_placeholder">
                            <svg class="w-6 h-6 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                        </span>
                    </div>
                    <div class="flex-1 space-y-1.5">
                        <input type="file" name="image_file" id="edit_image_file" accept="image/*" class="w-full text-xs text-slate-400 file:mr-2 file:py-1 file:px-2.5 file:rounded-lg file:border-0 file:text-[11px] file:font-semibold file:bg-emerald-500/20 file:text-emerald-400 hover:file:bg-emerald-500/30 cursor-pointer" onchange="previewServiceFile(this, 'edit_image_preview_img', 'edit_image_preview_placeholder')">
                        <input type="text" id="edit_image_url" name="image" placeholder="Or enter direct image URL" class="w-full bg-obsidian-850 border border-white/10 rounded-xl px-3 py-1.5 text-xs text-white">
                        <label class="flex items-center gap-2 cursor-pointer mt-1">
                            <input type="checkbox" name="remove_image" value="1" class="rounded accent-rose-500 w-3.5 h-3.5">
                            <span class="text-[11px] text-slate-400 hover:text-rose-400">Remove current image</span>
                        </label>
                    </div>
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1">Short Description</label>
                <textarea id="edit_short_description" name="short_description" rows="2" class="w-full bg-obsidian-850 border border-white/10 rounded-xl px-3.5 py-2 text-xs text-white"></textarea>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1">Full Description</label>
                <textarea id="edit_description" name="description" rows="3" class="w-full bg-obsidian-850 border border-white/10 rounded-xl px-3.5 py-2 text-xs text-white"></textarea>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1">Key Features (1 per line)</label>
                <textarea id="edit_features" name="features" rows="3" class="w-full bg-obsidian-850 border border-white/10 rounded-xl px-3.5 py-2 text-xs text-white font-mono"></textarea>
            </div>

            <div class="flex items-center justify-between pt-2 border-t border-white/5">
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" id="edit_is_active_checkbox" name="is_active" value="1" class="rounded accent-emerald-500 w-4 h-4">
                    <span class="text-xs font-semibold text-slate-300">Service is active & bookable</span>
                </label>

                <div class="flex items-center gap-3">
                    <button type="button" onclick="document.getElementById('editServiceModal').classList.add('hidden')" class="px-4 py-2 rounded-xl bg-white/10 hover:bg-white/20 text-white text-xs font-medium cursor-pointer">Cancel</button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs shadow-lg shadow-emerald-600/20 cursor-pointer">Update Service</button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
var __services = @json($services->keyBy('id'));

function previewServiceFile(input, imgId, placeholderId) {
    var img = document.getElementById(imgId);
    var placeholder = document.getElementById(placeholderId);
    if (input.files && input.files[0]) {
        var reader = new FileReader();
        reader.onload = function(e) {
            img.src = e.target.result;
            img.classList.remove('hidden');
            if (placeholder) placeholder.classList.add('hidden');
        };
        reader.readAsDataURL(input.files[0]);
    }
}

function openEditModal(service) {
    document.getElementById('editServiceForm').action = '/admin/services/' + service.id;
    document.getElementById('edit_name').value = service.name || '';
    document.getElementById('edit_slug').value = service.slug || '';
    document.getElementById('edit_subtitle').value = service.subtitle || '';
    document.getElementById('edit_button_text').value = service.button_text || 'Book Now';
    document.getElementById('edit_price_from').value = service.price_from || '0.00';
    document.getElementById('edit_price_is_tbc').checked = Boolean(service.price_is_tbc);
    document.getElementById('edit_duration_minutes').value = service.duration_minutes || 60;
    document.getElementById('edit_short_description').value = service.short_description || '';
    document.getElementById('edit_description').value = service.description || '';
    
    // Service image preview in edit modal
    var editImg = document.getElementById('edit_image_preview_img');
    var editPlaceholder = document.getElementById('edit_image_preview_placeholder');
    var editImageUrlInput = document.getElementById('edit_image_url');
    if (service.image) {
        editImg.src = service.image;
        editImg.classList.remove('hidden');
        if (editPlaceholder) editPlaceholder.classList.add('hidden');
        if (editImageUrlInput) editImageUrlInput.value = service.image;
    } else {
        editImg.src = '';
        editImg.classList.add('hidden');
        if (editPlaceholder) editPlaceholder.classList.remove('hidden');
        if (editImageUrlInput) editImageUrlInput.value = '';
    }

    let featuresStr = '';
    if (Array.isArray(service.features)) {
        featuresStr = service.features.join('\n');
    }
    document.getElementById('edit_features').value = featuresStr;

    var activeCb = document.getElementById('edit_is_active_checkbox');
    if (activeCb) {
        activeCb.checked = (service.is_active !== undefined && service.is_active !== null) ? Boolean(service.is_active) : true;
    }

    document.getElementById('editServiceModal').classList.remove('hidden');
}

// Auto-uncheck TBC checkbox if admin inputs positive price
document.addEventListener('DOMContentLoaded', function() {
    var editPriceInput = document.getElementById('edit_price_from');
    var editTbcCheckbox = document.getElementById('edit_price_is_tbc');
    if (editPriceInput && editTbcCheckbox) {
        editPriceInput.addEventListener('input', function() {
            if (parseFloat(this.value) > 0) {
                editTbcCheckbox.checked = false;
            }
        });
    }
});
</script>
@endsection
